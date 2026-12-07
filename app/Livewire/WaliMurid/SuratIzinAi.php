<?php

namespace App\Livewire\WaliMurid;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Notifikasi;
use App\Models\Siswa;
use App\Models\Wali;
use App\Services\GeminiAiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class SuratIzinAi extends Component
{
    public ?int $siswa_id = null;
    public string $status_hadir = 'sakit';
    public string $tanggal = '';
    public string $alasan = '';
    public string $draf_surat = '';

    #[Locked]
    public string $catatan_resmi = '';

    #[Locked]
    public string $pesan_ke_guru = '';

    #[Locked]
    public string $balasan_ke_wali = '';

    #[Locked]
    public bool $isAiGenerated = false;

    #[Locked]
    public bool $usedFallback = false;
    public bool $isLoadingAi = false;
    public bool $isSubmitting = false;
    public string $successMessage = '';
    public string $errorMessage = '';
    public ?int $filterAnakId = null;

    /**
     * Inisialisasi komponen Surat Izin AI
     */
    public function mount(?int $anakId = null): void
    {
        $this->tanggal = Carbon::now()->toDateString();

        $user = Auth::user();
        if ($user) {
            $wali = $user->wali;
            if ($wali) {
                $children = $wali->siswas;
                if ($children->isNotEmpty()) {
                    if ($anakId && $children->contains('id', $anakId)) {
                        $this->siswa_id = $anakId;
                    } else {
                        $this->siswa_id = (int) $children->first()->id;
                    }
                }
            }
        }
    }

    public function updatedSiswaId(): void
    {
        $this->resetDraft();
    }

    public function updatedTanggal(): void
    {
        $this->resetDraft();
    }

    public function updatedStatusHadir(): void
    {
        $this->resetDraft();
    }

    public function updatedAlasan(): void
    {
        $this->resetDraft();
    }

    private function resetDraft(): void
    {
        $this->draf_surat = '';
        $this->catatan_resmi = '';
        $this->pesan_ke_guru = '';
        $this->balasan_ke_wali = '';
        $this->isAiGenerated = false;
        $this->usedFallback = false;
    }

    /**
     * Dapatkan daftar anak yang sah terhubung dengan akun Wali Murid
     *
     * @return \Illuminate\Support\Collection<int, Siswa>
     */
    protected function getAuthorizedChildren()
    {
        $user = Auth::user();
        if (!$user) {
            return collect();
        }

        $wali = $user->wali;
        if (!$wali) {
            return collect();
        }

        return $wali->siswas()->with('kelasModel.waliKelas')->get();
    }

    /**
     * Generate draf surat izin dengan bantuan Google Gemini AI
     */
    public function buatDrafAi(): void
    {
        $this->resetFeedback();

        $this->validate([
            'siswa_id' => 'required|integer|exists:siswas,id',
            'status_hadir' => 'required|in:izin,sakit',
            'tanggal' => 'required|date',
            'alasan' => 'required|string|min:3|max:500',
        ], [
            'siswa_id.required' => 'Pilih ananda terlebih dahulu.',
            'status_hadir.required' => 'Pilih jenis ketidakhadiran (Izin / Sakit).',
            'tanggal.required' => 'Pilih tanggal ketidakhadiran.',
            'alasan.required' => 'Tuliskan alasan atau keterangan singkat.',
            'alasan.min' => 'Alasan minimal terdiri dari 3 karakter.',
            'alasan.max' => 'Alasan maksimal 500 karakter.',
        ]);

        // Verifikasi kepemilikan ananda (Authorization Security Check)
        $children = $this->getAuthorizedChildren();
        if (!$children->contains('id', $this->siswa_id)) {
            $this->errorMessage = 'Akses ditolak: Data santri tidak terhubung dengan akun Anda.';
            return;
        }

        $siswa = $children->firstWhere('id', $this->siswa_id);
        $this->isLoadingAi = true;

        try {
            $aiService = app(GeminiAiService::class);
            $aiResult = $aiService->prosesSuratIzin(
                $siswa->nama_lengkap,
                $this->status_hadir,
                $this->alasan,
                $this->tanggal
            );

            $this->catatan_resmi = $aiResult['catatan_resmi'] ?? '';
            $this->pesan_ke_guru = $aiResult['pesan_ke_guru'] ?? '';
            $this->balasan_ke_wali = $aiResult['balasan_ke_wali'] ?? '';
            $this->draf_surat = $this->pesan_ke_guru ?: $this->alasan;
            $this->isAiGenerated = true;
            $this->usedFallback = ($aiResult['source'] ?? '') !== 'gemini-ai';
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            // Fallback aman jika terjadi kegagalan jaringan atau kuota AI
            $label = $this->status_hadir === 'sakit' ? 'Sakit' : 'Izin';
            $tglFormat = Carbon::parse($this->tanggal)->translatedFormat('l, d F Y');
            $this->draf_surat = "Assalamu'alaikum Warahmatullahi Wabarakatuh. "
                . "Ustadz/Ustadzah wali kelas yang kami hormati, mengabarkan bahwa ananda {$siswa->nama_lengkap} "
                . "pada {$tglFormat} berhalangan hadir ke sekolah dikarenakan {$label}: '{$this->alasan}'. "
                . "Mohon izin dan doanya agar ananda lekas sehat/dilancarkan. Jazakumullahu khairan katsiran.";
            $this->catatan_resmi = "{$label}: " . ucfirst(rtrim($this->alasan, '.')) . " (Surat Wali).";
            $this->isAiGenerated = false;
            $this->usedFallback = true;
        } finally {
            $this->isLoadingAi = false;
        }
    }

    /**
     * Kirim surat izin ke sistem sekolah dan rekap ke absensi
     */
    public function kirimSurat(): void
    {
        if ($this->isSubmitting) {
            return;
        }
        $this->isSubmitting = true;
        $this->resetFeedback();

        try {
            $this->validate([
                'siswa_id' => 'required|integer|exists:siswas,id',
                'status_hadir' => 'required|in:izin,sakit',
                'tanggal' => 'required|date',
                'alasan' => 'required|string|min:3|max:500',
                'draf_surat' => 'nullable|string|max:2000',
            ], [
                'siswa_id.required' => 'Pilih ananda terlebih dahulu.',
                'status_hadir.required' => 'Pilih jenis ketidakhadiran (Izin / Sakit).',
                'tanggal.required' => 'Pilih tanggal ketidakhadiran.',
                'alasan.required' => 'Tuliskan alasan atau keterangan singkat.',
            ]);

            $children = $this->getAuthorizedChildren();
            if (!$children->contains('id', $this->siswa_id)) {
                $this->errorMessage = 'Akses ditolak: Data santri tidak terhubung dengan akun Anda.';
                $this->isSubmitting = false;
                return;
            }

            $siswa = Siswa::with('kelasModel.waliKelas')->findOrFail($this->siswa_id);
            $user = Auth::user();
            $wali = $user ? $user->wali : null;
            $label = $this->status_hadir === 'izin' ? 'Izin' : 'Sakit';
            $tglFormat = Carbon::parse($this->tanggal)->translatedFormat('l, d F Y');

            // Susun catatan presensi resmi
            $catatan = $this->catatan_resmi;
            if (empty($catatan)) {
                $catatan = "{$label}: " . ucfirst(rtrim($this->alasan, '.')) . " (Pemberitahuan Wali Santri).";
            }

            // Susun pesan surat yang dikirim ke guru
            $pesanKirim = !empty($this->draf_surat)
                ? $this->draf_surat
                : "Wali santri memberitahukan surat {$label} ananda {$siswa->nama_lengkap} pada {$tglFormat}.";

            // 1. Simpan rekapan presensi & notifikasi secara atomik (hanya ke Wali Kelas + Admin, bukan semua guru)
            $tanggalParsed = Carbon::parse($this->tanggal)
                ->timezone(config('app.timezone', 'Asia/Jakarta'))
                ->toDateString();

            if (\App\Models\RaporSiswa::isDateLockedByPublishedRapor($siswa->id, $tanggalParsed)) {
                $this->errorMessage = 'Tanggal tersebut sudah masuk dalam Rapor resmi yang diterbitkan. Hubungi wali kelas untuk koreksi resmi.';
                return;
            }

            $balasan = $this->balasan_ke_wali;
            if (empty($balasan)) {
                $balasan = ($this->status_hadir === 'sakit')
                    ? "Jazakumullahu khairan. Semoga ananda {$siswa->nama_lengkap} lekas sembuh."
                    : "Jazakumullahu khairan. Surat izin ananda {$siswa->nama_lengkap} telah diterima.";
            }

            \Illuminate\Support\Facades\DB::transaction(function () use (
                $siswa,
                $tanggalParsed,
                $catatan,
                $label,
                $pesanKirim,
                $balasan,
                $wali,
                $user
            ) {
                $sk = \App\Models\SiswaKelas::where('siswa_id', $siswa->id)->where('status', 'aktif')->latest()->first();

                Absensi::where('siswa_id', $siswa->id)
                    ->where('tanggal', $tanggalParsed)
                    ->lockForUpdate()
                    ->first();

                Absensi::updateOrCreate(
                    [
                        'siswa_id' => $siswa->id,
                        'tanggal' => $tanggalParsed,
                    ],
                    [
                        'siswa_kelas_id' => $sk?->id,
                        'guru_id' => $siswa->kelasModel?->wali_kelas_id,
                        'status_hadir' => $this->status_hadir,
                        'keterangan' => $catatan,
                    ]
                );

                $namaKelas = $siswa->kelasModel?->nama_kelas ?? ($siswa->kelas ?? 'TKIT');
                $notifLink = route('absensi.index', [
                    'tanggal' => $tanggalParsed,
                    'kelas_id' => $siswa->kelas_id,
                ]);

                $now = now();
                $notifRows = [];
                $notifiedUserIds = [];

                if ($siswa->kelasModel && $siswa->kelasModel->waliKelas) {
                    $waliKelas = $siswa->kelasModel->waliKelas;
                    $notifRows[] = [
                        'user_id' => $waliKelas->user_id,
                        'guru_id' => $waliKelas->id,
                        'wali_murid_id' => null,
                        'judul' => "Surat {$label} Masuk: {$siswa->nama_lengkap} ({$namaKelas})",
                        'isi' => $pesanKirim,
                        'tipe' => 'izin_sakit',
                        'link_url' => $notifLink,
                        'dibaca_pada' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if ($waliKelas->user_id) {
                        $notifiedUserIds[] = $waliKelas->user_id;
                    }
                }

                $adminIds = \App\Models\User::where('role', 'admin')
                    ->where('account_status', 'active')
                    ->when(!empty($notifiedUserIds), fn ($q) => $q->whereNotIn('id', $notifiedUserIds))
                    ->pluck('id');

                foreach ($adminIds as $adminId) {
                    $notifRows[] = [
                        'user_id' => $adminId,
                        'guru_id' => null,
                        'wali_murid_id' => null,
                        'judul' => "Surat {$label} Santri: {$siswa->nama_lengkap} ({$namaKelas})",
                        'isi' => $pesanKirim,
                        'tipe' => 'izin_sakit',
                        'link_url' => $notifLink,
                        'dibaca_pada' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($user) {
                    $notifRows[] = [
                        'user_id' => $user->id,
                        'guru_id' => null,
                        'wali_murid_id' => $wali?->id,
                        'judul' => "Surat {$label}: {$siswa->nama_lengkap} Telah Diterima Sekolah",
                        'isi' => $balasan . " (Catatan Presensi: {$catatan})",
                        'tipe' => 'izin_sakit',
                        'link_url' => route('wali.absensi'),
                        'dibaca_pada' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (!empty($notifRows)) {
                    Notifikasi::insert($notifRows);
                }
            });

            $this->successMessage = "Alhamdulillah! Surat {$label} ananda {$siswa->nama_lengkap} berhasil dikirim.";
            $this->alasan = '';
            $this->draf_surat = '';
            $this->catatan_resmi = '';
            $this->pesan_ke_guru = '';
            $this->balasan_ke_wali = '';
            $this->isAiGenerated = false;
        } catch (ValidationException $e) {
            $this->isSubmitting = false;
            throw $e;
        } catch (Throwable $e) {
            $this->errorMessage = 'Terjadi kendala saat mengirim surat izin: ' . $e->getMessage();
        } finally {
            $this->isSubmitting = false;
        }
    }

    /**
     * Batalkan draf AI dan kembali ke mode awal
     */
    public function batalDraf(): void
    {
        $this->draf_surat = '';
        $this->catatan_resmi = '';
        $this->pesan_ke_guru = '';
        $this->balasan_ke_wali = '';
        $this->isAiGenerated = false;
        $this->resetFeedback();
    }

    /**
     * Reset notifikasi umpan balik
     */
    protected function resetFeedback(): void
    {
        $this->successMessage = '';
        $this->errorMessage = '';
    }

    /**
     * Render komponen Livewire Surat Izin AI
     */
    public function render()
    {
        $anakList = $this->getAuthorizedChildren();
        $anakIds = $anakList->pluck('id');

        $riwayatIzin = Absensi::with(['siswa.kelasModel'])
            ->whereIn('siswa_id', $anakIds)
            ->whereIn('status_hadir', ['izin', 'sakit'])
            ->when($this->filterAnakId, function ($query) {
                $query->where('siswa_id', $this->filterAnakId);
            })
            ->orderBy('tanggal', 'desc')
            ->take(15)
            ->get();

        return view('livewire.wali-murid.surat-izin-ai', [
            'anakList' => $anakList,
            'riwayatIzin' => $riwayatIzin,
        ]);
    }
}

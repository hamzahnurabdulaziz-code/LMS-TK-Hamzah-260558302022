<?php

namespace App\Livewire;

use App\Models\Absensi;
use App\Models\Notifikasi;
use App\Models\Siswa;
use App\Models\Wali;
use Carbon\Carbon;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class WaliPortalRealtime extends Component
{
    public string $activeTab = 'ringkasan'; // 'ringkasan' | 'izin' | 'notifikasi'

    // Form Kirim Izin
    public string $izin_siswa_id = '';
    public string $izin_tanggal = '';
    public string $izin_status = 'izin'; // 'izin' | 'sakit'
    public string $izin_keterangan = '';

    // Alert feedback
    public string $successAlert = '';
    public string $errorMessage = '';

    public function mount()
    {
        $this->izin_tanggal = Carbon::now()->toDateString();
        $user = Auth::user();
        if ($user && $user->isWaliMurid() && $user->waliProfile) {
            $firstSiswa = $user->waliProfile->siswas->first();
            if ($firstSiswa) {
                $this->izin_siswa_id = (string) $firstSiswa->id;
            }
        }
    }

    public function setTab(string $tab)
    {
        $this->activeTab = $tab;
        $this->successAlert = '';
        $this->errorMessage = '';
    }

    public function markNotifRead(int $notifId)
    {
        $user = Auth::user();
        if ($user) {
            $notif = Notifikasi::where('id', $notifId)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if ($user->waliProfile) {
                        $q->orWhere('wali_murid_id', $user->waliProfile->id);
                    }
                    if ($user->guru) {
                        $q->orWhere('guru_id', $user->guru->id);
                    }
                })
                ->first();
            if ($notif) {
                $notif->update(['dibaca_pada' => now()]);
            }
        }
    }

    public function markAllNotifRead()
    {
        $user = Auth::user();
        if ($user) {
            Notifikasi::whereNull('dibaca_pada')
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if ($user->waliProfile) {
                        $q->orWhere('wali_murid_id', $user->waliProfile->id);
                    }
                    if ($user->guru) {
                        $q->orWhere('guru_id', $user->guru->id);
                    }
                })
                ->update(['dibaca_pada' => now()]);
            $this->successAlert = 'Seluruh pesan notifikasi berhasil ditandai telah dibaca.';
        }
    }

    public function kirimIzin()
    {
        $user = Auth::user();
        $wali = $user?->waliProfile;

        if (!$user || !$user->isWaliMurid() || !$wali) {
            abort(403, 'Akses ditolak: Hanya Wali Murid yang berwenang dapat mengirim surat izin.');
        }

        $this->validate([
            'izin_siswa_id' => 'required|integer|exists:siswas,id',
            'izin_tanggal' => 'required|date',
            'izin_status' => 'required|in:izin,sakit',
            'izin_keterangan' => 'required|string|min:4|max:500',
        ], [
            'izin_siswa_id.required' => 'Pilih ananda terlebih dahulu.',
            'izin_tanggal.required' => 'Pilih tanggal ketidakhadiran.',
            'izin_keterangan.required' => 'Tuliskan alasan izin / sakit secara jelas.',
            'izin_keterangan.min' => 'Alasan minimal 4 karakter.',
        ]);

        // Verifikasi kepemilikan anak secara ketat dari database (cegah IDOR)
        if (!$wali->siswas()->where('siswas.id', (int) $this->izin_siswa_id)->exists()) {
            abort(403, 'Akses ditolak: Santri tidak terhubung dengan akun Anda.');
        }

        $siswa = Siswa::with('kelasModel.waliKelas')->findOrFail((int) $this->izin_siswa_id);
        $tanggal = Carbon::parse($this->izin_tanggal)
            ->timezone(config('app.timezone', 'Asia/Jakarta'))
            ->toDateString();

        if (\App\Models\RaporSiswa::isDateLockedByPublishedRapor($siswa->id, $tanggal)) {
            $this->addError('izin_tanggal', 'Tanggal tersebut sudah masuk dalam Rapor resmi yang diterbitkan. Hubungi wali kelas untuk koreksi.');
            return;
        }

        $statusLabel = $this->izin_status === 'sakit' ? 'Sakit' : 'Izin';
        $tglFormatted = Carbon::parse($tanggal)->translatedFormat('l, d F Y');

        // 1. Eksekusi AI Gemini / Smart Engine untuk proses surat izin otomatis
        $aiService = app(\App\Services\GeminiAiService::class);
        $aiResult = $aiService->prosesSuratIzin(
            $siswa->nama_lengkap,
            $this->izin_status,
            $this->izin_keterangan,
            $tanggal
        );

        $catatanResmi = $aiResult['catatan_resmi'] ?? ("{$statusLabel}: " . trim($this->izin_keterangan) . ' (Pemberitahuan Wali Santri).');
        $pesanGuru = $aiResult['pesan_ke_guru'] ?? "Wali santri mengabarkan surat {$statusLabel} untuk ananda {$siswa->nama_lengkap} pada {$tglFormatted}. Keterangan: " . trim($this->izin_keterangan);
        $balasanWali = $aiResult['balasan_ke_wali'] ?? "Jazakumullahu khairan. Pemberitahuan {$statusLabel} ananda {$siswa->nama_lengkap} telah diterima dan tercatat di buku presensi sekolah.";

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $siswa,
            $user,
            $wali,
            $tanggal,
            $statusLabel,
            $catatanResmi,
            $pesanGuru,
            $balasanWali
        ) {
            $existing = Absensi::where('siswa_id', $siswa->id)
                ->where('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            $oldStatus = $existing?->status_hadir;
            $sk = \App\Models\SiswaKelas::where('siswa_id', $siswa->id)->where('status', 'aktif')->latest()->first();

            // 2. Catat atomik ke Database Absensi (cegah duplikat tanggal)
            $absensi = Absensi::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'tanggal' => $tanggal,
                ],
                [
                    'siswa_kelas_id' => $sk?->id ?? $existing?->siswa_kelas_id,
                    'guru_id' => $siswa->kelasModel?->wali_kelas_id ?? $existing?->guru_id,
                    'status_hadir' => $this->izin_status,
                    'keterangan' => $catatanResmi,
                ]
            );

            \App\Models\AuditLog::log(
                $existing ? 'update_izin_wali' : 'create_izin_wali',
                'absensis',
                $absensi->id,
                "Wali {$user->name} mengirim {$statusLabel} untuk {$siswa->nama_lengkap} tanggal {$tanggal}"
                    . ($oldStatus ? " (status sebelumnya: {$oldStatus})" : ''),
                $user->id
            );

            // 3. Kirim notifikasi hanya ke Wali Kelas anak tersebut + Administrator
            $namaKelas = $siswa->kelasModel?->nama_kelas ?? ($siswa->kelas ?? 'TKIT');
            $notifLink = route('absensi.index', [
                'tanggal' => $tanggal,
                'kelas_id' => $siswa->kelas_id,
            ]);

            $notifiedUserIds = [];
            if ($siswa->kelasModel && $siswa->kelasModel->waliKelas && $siswa->kelasModel->waliKelas->user_id) {
                $waliKelas = $siswa->kelasModel->waliKelas;
                Notifikasi::create([
                    'user_id' => $waliKelas->user_id,
                    'guru_id' => $waliKelas->id,
                    'judul' => "Surat {$statusLabel} Masuk: {$siswa->nama_lengkap} ({$namaKelas})",
                    'isi' => $pesanGuru,
                    'tipe' => 'izin_sakit',
                    'link_url' => $notifLink,
                    'dibaca_pada' => null,
                ]);
                $notifiedUserIds[] = $waliKelas->user_id;
            }

            $admins = \App\Models\User::where('role', 'admin')
                ->where('account_status', 'active')
                ->whereNotIn('id', $notifiedUserIds)
                ->get();

            foreach ($admins as $admin) {
                Notifikasi::create([
                    'user_id' => $admin->id,
                    'judul' => "Surat {$statusLabel} Santri: {$siswa->nama_lengkap} ({$namaKelas})",
                    'isi' => $pesanGuru,
                    'tipe' => 'izin_sakit',
                    'link_url' => $notifLink,
                    'dibaca_pada' => null,
                ]);
            }

            // 4. Catat notifikasi konfirmasi di akun Wali Murid
            Notifikasi::create([
                'user_id' => $user->id,
                'wali_murid_id' => $wali->id,
                'judul' => "Surat {$statusLabel}: {$siswa->nama_lengkap} Telah Diterima Sekolah",
                'isi' => $balasanWali . " (Catatan Presensi: {$catatanResmi})",
                'tipe' => 'izin_sakit',
                'link_url' => route('wali.absensi'),
                'dibaca_pada' => null,
            ]);
        });

        $this->successAlert = "Alhamdulillah! Surat {$statusLabel} ananda {$siswa->nama_lengkap} telah berhasil terkirim dan tercatat pada buku presensi kelas.";
        $this->izin_keterangan = '';
    }

    public function render()
    {
        $user = Auth::user();
        $wali = $user ? $user->waliProfile : null;
        $sinceDate = now()->subDays(30)->toDateString();
        $anaks = $wali ? $wali->siswas()->with([
            'kelasModel',
            'absensis' => fn ($q) => $q->where('tanggal', '>=', $sinceDate)->orderBy('tanggal', 'desc'),
            'perkembangans' => fn ($q) => $q->where('tanggal', '>=', $sinceDate)->orderBy('tanggal', 'desc'),
        ])->get() : collect();

        foreach ($anaks as $anak) {
            $anak->setRelation('absensis', $anak->absensis->take(7));
            $anak->setRelation('perkembangans', $anak->perkembangans->take(5));
        }

        // Notifikasi wali
        $notifikasis = $wali ? Notifikasi::where('wali_murid_id', $wali->id)
            ->orderBy('created_at', 'desc')
            ->take(15)
            ->get() : collect();

        $unreadCount = $notifikasis->whereNull('dibaca_pada')->count();

        return view('livewire.wali-portal-realtime', [
            'anaks' => $anaks,
            'notifikasis' => $notifikasis,
            'unreadCount' => $unreadCount,
            'wali' => $wali,
        ]);
    }
}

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
        $this->validate([
            'izin_siswa_id' => 'required|exists:siswas,id',
            'izin_tanggal' => 'required|date',
            'izin_status' => 'required|in:izin,sakit',
            'izin_keterangan' => 'required|string|min:4',
        ], [
            'izin_siswa_id.required' => 'Pilih ananda terlebih dahulu.',
            'izin_tanggal.required' => 'Pilih tanggal ketidakhadiran.',
            'izin_keterangan.required' => 'Tuliskan alasan izin / sakit secara jelas.',
            'izin_keterangan.min' => 'Alasan minimal 4 karakter.',
        ]);

        $siswa = Siswa::with('kelasModel.waliKelas')->find($this->izin_siswa_id);
        if (!$siswa) {
            $this->errorMessage = 'Santri tidak ditemukan.';
            return;
        }

        $user = Auth::user();
        $statusLabel = $this->izin_status === 'sakit' ? 'Sakit' : 'Izin';
        $tglFormatted = Carbon::parse($this->izin_tanggal)->translatedFormat('l, d F Y');

        // 1. Eksekusi AI Gemini / Smart Engine untuk proses surat izin otomatis
        $aiService = app(\App\Services\GeminiAiService::class);
        $aiResult = $aiService->prosesSuratIzin(
            $siswa->nama_lengkap,
            $this->izin_status,
            $this->izin_keterangan,
            $this->izin_tanggal
        );

        $catatanResmi = $aiResult['catatan_resmi'] ?? ("{$statusLabel}: " . trim($this->izin_keterangan) . " (Pemberitahuan Wali Santri).");
        $pesanGuru = $aiResult['pesan_ke_guru'] ?? "Wali santri mengabarkan surat {$statusLabel} untuk ananda {$siswa->nama_lengkap} pada {$tglFormatted}. Keterangan: " . trim($this->izin_keterangan);
        $balasanWali = $aiResult['balasan_ke_wali'] ?? "Jazakumullahu khairan. Pemberitahuan {$statusLabel} ananda {$siswa->nama_lengkap} telah diterima dan tercatat di buku presensi sekolah.";

        // 2. Catat otomatis ke Database Absensi (Tanpa repot guru entri manual)
        Absensi::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'tanggal' => $this->izin_tanggal,
            ],
            [
                'status_hadir' => $this->izin_status,
                'keterangan' => $catatanResmi,
            ]
        );

        // 3. Kirim notifikasi instan ke Wali Kelas & Seluruh Guru
        $namaKelas = $siswa->kelasModel?->nama_kelas ?? ($siswa->kelas ?? 'TKIT');
        $notifLink = route('absensi.index', [
            'tanggal' => $this->izin_tanggal,
            'kelas_id' => $siswa->kelas_id,
        ]);

        $notifiedUserIds = [];
        if ($siswa->kelasModel && $siswa->kelasModel->waliKelas) {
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
            if ($waliKelas->user_id) {
                $notifiedUserIds[] = $waliKelas->user_id;
            }
        }

        // Broadcast notifikasi ke seluruh guru aktif lainnya
        $otherGurus = \App\Models\Guru::where('is_active', true)
            ->whereNotNull('user_id')
            ->whereNotIn('user_id', $notifiedUserIds)
            ->get();

        foreach ($otherGurus as $g) {
            Notifikasi::create([
                'user_id' => $g->user_id,
                'guru_id' => $g->id,
                'judul' => "Surat {$statusLabel} Santri: {$siswa->nama_lengkap} ({$namaKelas})",
                'isi' => $pesanGuru,
                'tipe' => 'izin_sakit',
                'link_url' => $notifLink,
                'dibaca_pada' => null,
            ]);
        }

        // 4. Catat notifikasi konfirmasi di akun Wali Murid
        if ($user && $user->waliProfile) {
            Notifikasi::create([
                'user_id' => $user->id,
                'wali_murid_id' => $user->waliProfile->id,
                'judul' => "Surat {$statusLabel}: {$siswa->nama_lengkap} Telah Diterima Sekolah",
                'isi' => $balasanWali . " (Catatan Presensi: {$catatanResmi})",
                'tipe' => 'izin_sakit',
                'link_url' => route('wali.absensi'),
                'dibaca_pada' => null,
            ]);
        }

        $this->successAlert = "Alhamdulillah! Surat {$statusLabel} ananda {$siswa->nama_lengkap} telah berhasil terkirim dan langsung tercatat pada buku presensi kelas. Ustadz/Ustadzah telah menerima pemberitahuan di sistem.";
        $this->izin_keterangan = '';
    }

    public function render()
    {
        $user = Auth::user();
        $wali = $user ? $user->waliProfile : null;
        $anaks = $wali ? $wali->siswas()->with(['kelasModel', 'absensis' => function ($q) {
            $q->orderBy('tanggal', 'desc')->take(7);
        }, 'perkembangans' => function ($q) {
            $q->orderBy('tanggal', 'desc')->take(5);
        }])->get() : collect();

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

<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\PerkembanganSiswa;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Pengumuman;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WaliMuridController extends Controller
{
    private function getWali()
    {
        $user = Auth::user();
        return $user->wali;
    }

    public function anak(Request $request)
    {
        $wali = $this->getWali();
        $anakList = $wali ? $wali->siswas()->with('kelasModel')->get() : collect();

        if ($request->filled('id')) {
            $selectedAnak = $anakList->firstWhere('id', $request->id);
            if (!$selectedAnak) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat data santri ini.');
            }
        } else {
            $selectedAnak = $anakList->first();
        }

        return view('wali.anak', compact('wali', 'anakList', 'selectedAnak'));
    }

    public function absensiAnak(Request $request)
    {
        $wali = $this->getWali();
        $anakList = $wali ? $wali->siswas()->with('kelasModel')->get() : collect();

        if ($request->filled('id')) {
            $selectedAnak = $anakList->firstWhere('id', $request->id);
            if (!$selectedAnak) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat absensi santri ini.');
            }
        } else {
            $selectedAnak = $anakList->first();
        }

        $absensis = collect();
        $stats = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];
        $todayAbsensi = null;

        if ($selectedAnak) {
            $absensis = Absensi::where('siswa_id', $selectedAnak->id)->latest('tanggal')->paginate(15);
            $stats = [
                'hadir' => Absensi::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'hadir')->count(),
                'izin' => Absensi::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'izin')->count(),
                'alpa' => Absensi::where('siswa_id', $selectedAnak->id)->whereIn('status_hadir', ['alpa', 'alpha'])->count(),
                'sakit' => Absensi::where('siswa_id', $selectedAnak->id)->where('status_hadir', 'sakit')->count(),
            ];

            $todayAbsensi = Absensi::where('siswa_id', $selectedAnak->id)
                ->where('tanggal', \Carbon\Carbon::today()->toDateString())
                ->first();
        }

        return view('wali.absensi', compact('wali', 'anakList', 'selectedAnak', 'absensis', 'stats', 'todayAbsensi'));
    }

    public function kirimIzin(Request $request)
    {
        $wali = $this->getWali();
        if (!$wali) {
            return redirect()->back()->with('error', 'Profil wali santri tidak ditemukan.');
        }

        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'tanggal' => 'required|date',
            'status_hadir' => 'required|in:izin,sakit',
            'keterangan' => 'required|string|max:500',
        ]);

        // Pastikan siswa benar-benar anak dari wali murid yang login
        $isLinked = $wali->siswas()->where('siswas.id', $validated['siswa_id'])->exists();
        if (!$isLinked) {
            return redirect()->back()->with('error', 'Data santri tidak terhubung dengan akun Anda.');
        }

        $siswa = Siswa::with('kelasModel.waliKelas')->findOrFail($validated['siswa_id']);
        $tglFormatted = \Carbon\Carbon::parse($validated['tanggal'])->translatedFormat('l, d F Y');
        $label = $validated['status_hadir'] === 'izin' ? 'Izin' : 'Sakit';

        // 1. Eksekusi AI Gemini / Smart Engine untuk proses surat izin otomatis
        $aiService = app(\App\Services\GeminiAiService::class);
        $aiResult = $aiService->prosesSuratIzin(
            $siswa->nama_lengkap,
            $validated['status_hadir'],
            $validated['keterangan'],
            $validated['tanggal']
        );

        $catatanResmi = $aiResult['catatan_resmi'] ?? ("{$label}: " . trim($validated['keterangan']) . " (Pemberitahuan Wali Santri).");
        $pesanGuru = $aiResult['pesan_ke_guru'] ?? "Wali santri mengabarkan surat {$label} untuk ananda {$siswa->nama_lengkap} pada {$tglFormatted}. Keterangan: " . trim($validated['keterangan']);
        $balasanWali = $aiResult['balasan_ke_wali'] ?? "Jazakumullahu khairan. Pemberitahuan {$label} ananda {$siswa->nama_lengkap} telah diterima dan tercatat di buku presensi sekolah.";

        // 2. Rekap presensi otomatis ke Database Absensi (Tanpa repot guru entri manual)
        Absensi::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'tanggal' => $validated['tanggal'],
            ],
            [
                'status_hadir' => $validated['status_hadir'],
                'keterangan' => $catatanResmi,
            ]
        );

        // 3. Notifikasi ke Guru (Wali Kelas & Guru Aktif)
        $namaKelas = $siswa->kelasModel?->nama_kelas ?? ($siswa->kelas ?? 'TKIT');
        $notifLink = route('absensi.index', [
            'tanggal' => $validated['tanggal'],
            'kelas_id' => $siswa->kelas_id,
        ]);

        $notifiedUserIds = [];
        if ($siswa->kelasModel && $siswa->kelasModel->waliKelas) {
            $waliKelas = $siswa->kelasModel->waliKelas;
            Notifikasi::create([
                'user_id' => $waliKelas->user_id,
                'guru_id' => $waliKelas->id,
                'judul' => "Surat {$label} Masuk: {$siswa->nama_lengkap} ({$namaKelas})",
                'isi' => $pesanGuru,
                'tipe' => 'izin_sakit',
                'link_url' => $notifLink,
                'dibaca_pada' => null,
            ]);
            if ($waliKelas->user_id) {
                $notifiedUserIds[] = $waliKelas->user_id;
            }
        }

        $otherGurus = \App\Models\Guru::where('is_active', true)
            ->whereNotNull('user_id')
            ->whereNotIn('user_id', $notifiedUserIds)
            ->get();

        foreach ($otherGurus as $g) {
            Notifikasi::create([
                'user_id' => $g->user_id,
                'guru_id' => $g->id,
                'judul' => "Surat {$label} Santri: {$siswa->nama_lengkap} ({$namaKelas})",
                'isi' => $pesanGuru,
                'tipe' => 'izin_sakit',
                'link_url' => $notifLink,
                'dibaca_pada' => null,
            ]);
        }

        // 4. Buat notifikasi riwayat di akun wali murid dengan doa Islami
        Notifikasi::create([
            'user_id' => Auth::id(),
            'wali_murid_id' => $wali->id,
            'judul' => "Surat {$label}: {$siswa->nama_lengkap} Telah Diterima Sekolah",
            'isi' => $balasanWali . " (Catatan Presensi: {$catatanResmi})",
            'tipe' => 'izin_sakit',
            'link_url' => route('wali.absensi'),
            'dibaca_pada' => null,
        ]);

        return redirect()->back()->with('success', "Alhamdulillah, surat {$label} ananda {$siswa->nama_lengkap} berhasil dikirim dan langsung tercatat pada presensi kelas. Pendidik/Guru telah menerima pemberitahuan di sistem.");
    }

    public function perkembanganAnak(Request $request)
    {
        $wali = $this->getWali();
        $anakList = $wali ? $wali->siswas()->with('kelasModel')->get() : collect();

        if ($request->filled('id')) {
            $selectedAnak = $anakList->firstWhere('id', $request->id);
            if (!$selectedAnak) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat catatan perkembangan santri ini.');
            }
        } else {
            $selectedAnak = $anakList->first();
        }

        $perkembangans = collect();
        if ($selectedAnak) {
            // Wali murid hanya dapat melihat catatan yang telah berstatus sudah_dibagikan (bukan draft)
            $perkembangans = PerkembanganSiswa::where('siswa_id', $selectedAnak->id)
                ->where('status_bagikan', 'sudah_dibagikan')
                ->with('guru')
                ->latest('tanggal')
                ->paginate(10);
        }

        return view('wali.perkembangan', compact('wali', 'anakList', 'selectedAnak', 'perkembangans'));
    }

    public function raporAnak(Request $request)
    {
        $wali = $this->getWali();
        $anakList = $wali ? $wali->siswas()->with('kelasModel')->get() : collect();

        if ($request->filled('id')) {
            $selectedAnak = $anakList->firstWhere('id', $request->id);
            if (!$selectedAnak) {
                abort(403, 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat rapor santri ini.');
            }
        } else {
            $selectedAnak = $anakList->first();
        }

        $rapors = collect();
        if ($selectedAnak) {
            // Wali murid hanya melihat rapor yang berstatus sudah_dibagikan (Test 28)
            $rapors = \App\Models\RaporSiswa::where('siswa_id', $selectedAnak->id)
                ->where('status', 'sudah_dibagikan')
                ->with(['kelas.waliKelas', 'tahunAjaran'])
                ->orderByDesc('tanggal_terbit')
                ->get();
        }

        return view('wali.rapor', compact('wali', 'anakList', 'selectedAnak', 'rapors'));
    }

    public function raporDetail(\App\Models\RaporSiswa $rapor)
    {
        $user = Auth::user();
        if (!in_array($rapor->status, ['sudah_dibagikan', 'published']) || !$rapor->siswa->walis->contains('user_id', $user->id)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang melihat dokumen rapor ini.');
        }

        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran']);
        $siswa = $rapor->siswa;

        $kegiatans = \App\Models\Kegiatan::with('kategori')
            ->where('kelas_id', $rapor->kelas_id)
            ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
            ->where('semester', $rapor->semester)
            ->where('status', 'aktif')
            ->get();

        $penilaians = \App\Models\PenilaianSiswa::where('siswa_id', $siswa->id)
            ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
            ->orderByDesc('tanggal_penilaian')
            ->get();

        $kategoriHasil = [];
        foreach ($kegiatans as $kegiatan) {
            $katNama = $kegiatan->kategori?->nama_kategori ?? 'Kegiatan Umum';
            $latestNilai = $penilaians->where('kegiatan_id', $kegiatan->id)->first();

            $kategoriHasil[$katNama][] = [
                'kegiatan' => $kegiatan,
                'capaian' => $latestNilai?->skala_capaian ?? 'Belum Dinilai',
                'catatan' => $latestNilai?->catatan_guru ?? '-',
                'tanggal' => $latestNilai?->tanggal_penilaian?->translatedFormat('d M Y') ?? '-',
            ];
        }

        return view('rapor.show', compact('rapor', 'siswa', 'kategoriHasil'));
    }

    public function jadwal()
    {
        $jadwals = Jadwal::orderBy('tanggal')->get();
        return view('wali.jadwal', compact('jadwals'));
    }

    public function pengumuman()
    {
        $pengumumans = Pengumuman::latest('tanggal_publish')->paginate(6);
        return view('wali.pengumuman', compact('pengumumans'));
    }

    public function notifikasi()
    {
        $wali = $this->getWali();
        $notifikasis = $wali ? $wali->notifikasis()->latest()->paginate(10) : collect();

        return view('wali.notifikasi', compact('notifikasis'));
    }

    public function markAsRead($id)
    {
        $user = Auth::user();
        if ($user) {
            $notif = Notifikasi::where('id', $id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if ($user->wali) {
                        $q->orWhere('wali_murid_id', $user->wali->id);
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

        if (request()->wantsJson()) {
            return response()->json(['status' => 'success']);
        }

        return back()->with('success', 'Notifikasi telah ditandai sudah dibaca.');
    }

    public function markAllRead()
    {
        $user = Auth::user();
        if ($user) {
            Notifikasi::whereNull('dibaca_pada')
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if ($user->wali) {
                        $q->orWhere('wali_murid_id', $user->wali->id);
                    }
                    if ($user->guru) {
                        $q->orWhere('guru_id', $user->guru->id);
                    }
                })
                ->update(['dibaca_pada' => now()]);
        }

        if (request()->wantsJson()) {
            return response()->json(['status' => 'success']);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }
}

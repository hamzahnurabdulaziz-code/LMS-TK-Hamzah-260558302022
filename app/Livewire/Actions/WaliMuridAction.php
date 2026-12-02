<?php

namespace App\Livewire\Actions;

use App\Models\Siswa;
use App\Models\Absensi;
use App\Models\Notifikasi;
use App\Models\Guru;
use App\Models\RaporSiswa;
use App\Models\Kegiatan;
use App\Models\PenilaianSiswa;
use App\Services\GeminiAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class WaliMuridAction
{
    public function kirimIzin(Request $request)
    {
        $user = Auth::user();
        $wali = $user?->wali;
        if (!$wali) {
            return redirect()->back()->with('error', 'Profil wali santri tidak ditemukan.');
        }

        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'tanggal' => 'required|date',
            'status_hadir' => 'required|in:izin,sakit',
            'keterangan' => 'required|string|max:500',
        ]);

        $isLinked = $wali->siswas()->where('siswas.id', $validated['siswa_id'])->exists();
        if (!$isLinked) {
            return redirect()->back()->with('error', 'Data santri tidak terhubung dengan akun Anda.');
        }

        $siswa = Siswa::with('kelasModel.waliKelas')->findOrFail($validated['siswa_id']);
        $tglFormatted = Carbon::parse($validated['tanggal'])->translatedFormat('l, d F Y');
        $label = $validated['status_hadir'] === 'izin' ? 'Izin' : 'Sakit';

        $aiService = app(GeminiAiService::class);
        $aiResult = $aiService->prosesSuratIzin(
            $siswa->nama_lengkap,
            $validated['status_hadir'],
            $validated['keterangan'],
            $validated['tanggal']
        );

        $catatanResmi = $aiResult['catatan_resmi'] ?? ("{$label}: " . trim($validated['keterangan']) . " (Pemberitahuan Wali Santri).");
        $pesanGuru = $aiResult['pesan_ke_guru'] ?? "Wali santri mengabarkan surat {$label} untuk ananda {$siswa->nama_lengkap} pada {$tglFormatted}. Keterangan: " . trim($validated['keterangan']);
        $balasanWali = $aiResult['balasan_ke_wali'] ?? "Jazakumullahu khairan. Pemberitahuan {$label} ananda {$siswa->nama_lengkap} telah diterima dan tercatat di buku presensi sekolah.";

        $waliKelas = $siswa->kelasModel?->waliKelas;
        $guruId = $waliKelas?->id ?? Guru::first()?->id;
        $sk = \App\Models\SiswaKelas::where('siswa_id', $siswa->id)->where('status', 'aktif')->latest()->first();

        Absensi::updateOrCreate(
            [
                'siswa_id' => $siswa->id,
                'tanggal' => $validated['tanggal'],
            ],
            [
                'siswa_kelas_id' => $sk?->id,
                'guru_id' => $guruId,
                'status_hadir' => $validated['status_hadir'],
                'keterangan' => $catatanResmi,
            ]
        );

        $namaKelas = $siswa->kelasModel ? $siswa->kelasModel->nama_kelas : 'Kelas TKIT';
        $notifLink = route('absensi.index', [
            'tanggal' => $validated['tanggal'],
            'kelas_id' => $siswa->kelas_id,
        ]);

        $notifiedUserIds = [];
        if ($waliKelas) {
            Notifikasi::create([
                'user_id' => $waliKelas->user_id ?? Auth::id(),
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

        $otherGurus = Guru::where('is_active', true)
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

    public function raporDetail(RaporSiswa $rapor)
    {
        $user = Auth::user();
        $isParent = $rapor->siswa && $rapor->siswa->walis->contains('user_id', $user->id);
        if (!$rapor->isPublished() || (!$user->isAdmin() && !$isParent)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang melihat dokumen rapor ini.');
        }

        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran']);
        $siswa = $rapor->siswa;

        $kegiatans = Kegiatan::with('kategori')
            ->where('kelas_id', $rapor->kelas_id)
            ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
            ->whereIn('semester', RaporSiswa::semesterVariants($rapor->semester))
            ->where('status', 'aktif')
            ->get();

        $penilaians = PenilaianSiswa::where('siswa_id', $siswa->id)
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

    public function raporPrint(RaporSiswa $rapor)
    {
        $user = Auth::user();
        $isParent = $rapor->siswa && $rapor->siswa->walis->contains('user_id', $user->id);
        if (!$rapor->isPublished() || (!$user->isAdmin() && !$isParent)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang mencetak dokumen rapor ini.');
        }

        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran']);
        $siswa = $rapor->siswa;

        $kegiatans = Kegiatan::with('kategori')
            ->where('kelas_id', $rapor->kelas_id)
            ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
            ->whereIn('semester', RaporSiswa::semesterVariants($rapor->semester))
            ->where('status', 'aktif')
            ->get();

        $penilaians = PenilaianSiswa::where('siswa_id', $siswa->id)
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
            ];
        }

        return view('rapor.print', compact('rapor', 'siswa', 'kategoriHasil'));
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

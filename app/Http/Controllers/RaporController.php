<?php

namespace App\Http\Controllers;

use App\Models\RaporSiswa;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\Kegiatan;
use App\Models\PenilaianSiswa;
use App\Models\Absensi;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RaporController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', RaporSiswa::class);

        $selectedKelasId = $request->input('kelas_id');
        $selectedTahunAjaranId = $request->input('tahun_ajaran_id');
        $selectedSemester = $request->input('semester', '1');

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();

        if (!$selectedTahunAjaranId && $tahunAjarans->isNotEmpty()) {
            $taAktif = TahunAjaran::active() ?? $tahunAjarans->first();
            $selectedTahunAjaranId = $taAktif?->id;
        }

        if (!$selectedKelasId && $kelasList->isNotEmpty()) {
            $selectedKelasId = $kelasList->first()->id;
        }

        $siswas = collect();
        $rapors = collect();

        if ($selectedKelasId && $selectedTahunAjaranId) {
            $siswas = Siswa::where('kelas_id', $selectedKelasId)->orderBy('nama_lengkap')->get();

            $rapors = RaporSiswa::where('kelas_id', $selectedKelasId)
                ->where('tahun_ajaran_id', $selectedTahunAjaranId)
                ->where('semester', $selectedSemester)
                ->get()
                ->keyBy('siswa_id');
        }

        return view('rapor.index', compact(
            'kelasList',
            'tahunAjarans',
            'siswas',
            'rapors',
            'selectedKelasId',
            'selectedTahunAjaranId',
            'selectedSemester'
        ));
    }

    public function generate(Request $request)
    {
        Gate::authorize('create', RaporSiswa::class);

        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'kelas_id' => 'required|exists:kelas,id',
            'tahun_ajaran_id' => 'required|exists:tahun_ajarans,id',
            'semester' => 'required|in:1,2,ganjil,genap',
        ]);

        $siswa = Siswa::findOrFail($validated['siswa_id']);
        $kelasId = $validated['kelas_id'];
        $taId = $validated['tahun_ajaran_id'];
        $semester = $validated['semester'];

        $ta = TahunAjaran::find($taId);

        // Hitung presensi nyata dari MySQL (hari tidak diabsen bukan alpa)
        $absensiQuery = Absensi::where('siswa_id', $siswa->id);
        if ($ta && $ta->tanggal_mulai && $ta->tanggal_selesai) {
            $absensiQuery->whereBetween('tanggal', [$ta->tanggal_mulai, $ta->tanggal_selesai]);
        }

        $totalHadir = (clone $absensiQuery)->where('status_hadir', 'hadir')->count();
        $totalSakit = (clone $absensiQuery)->where('status_hadir', 'sakit')->count();
        $totalIzin = (clone $absensiQuery)->where('status_hadir', 'izin')->count();
        $totalAlpa = (clone $absensiQuery)->whereIn('status_hadir', ['alpa', 'alpha'])->count();

        // Cari atau buat draft rapor
        $rapor = RaporSiswa::firstOrNew([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $taId,
            'semester' => $semester,
        ]);

        $rapor->total_hadir = $totalHadir;
        $rapor->total_sakit = $totalSakit;
        $rapor->total_izin = $totalIzin;
        $rapor->total_alpa = $totalAlpa;

        if (!$rapor->exists) {
            $rapor->status = 'draft';
            $rapor->versi = 1;
        }

        $rapor->save();

        AuditLog::log(
            'create',
            'rapor_siswas',
            $rapor->id,
            "Generate rapor santri {$siswa->nama_lengkap} semester {$semester}"
        );

        return redirect()
            ->route('rapor.show', $rapor->id)
            ->with('success', "Rapor santri {$siswa->nama_lengkap} berhasil disusun!");
    }

    public function show(RaporSiswa $rapor)
    {
        Gate::authorize('view', $rapor);

        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran', 'publisher', 'updater']);
        $siswa = $rapor->siswa;

        // Ambil capaian per kegiatan & per kategori
        $kegiatans = Kegiatan::with('kategori')
            ->where('kelas_id', $rapor->kelas_id)
            ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
            ->where('semester', $rapor->semester)
            ->where('status', 'aktif')
            ->get();

        $penilaians = PenilaianSiswa::where('siswa_id', $siswa->id)
            ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
            ->orderByDesc('tanggal_penilaian')
            ->get();

        // Kelompokkan per kategori kegiatan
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

        // Ambil riwayat presensi santri untuk koreksi presensi
        $absensis = Absensi::where('siswa_id', $siswa->id)
            ->orderByDesc('tanggal')
            ->limit(60)
            ->get();

        return view('rapor.show', compact('rapor', 'siswa', 'kategoriHasil', 'absensis'));
    }

    public function edit(RaporSiswa $rapor)
    {
        Gate::authorize('update', $rapor);

        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran', 'publisher', 'updater']);
        $siswa = $rapor->siswa;

        $kegiatans = Kegiatan::with('kategori')
            ->where('kelas_id', $rapor->kelas_id)
            ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
            ->where('semester', $rapor->semester)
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
                'capaian' => $latestNilai?->skala_capaian ?? '',
                'catatan' => $latestNilai?->catatan_guru ?? '',
                'tanggal' => $latestNilai?->tanggal_penilaian?->translatedFormat('d M Y') ?? '-',
            ];
        }

        $absensis = Absensi::where('siswa_id', $siswa->id)
            ->orderByDesc('tanggal')
            ->limit(60)
            ->get();

        return view('rapor.edit', compact('rapor', 'siswa', 'kategoriHasil', 'absensis'));
    }

    public function update(Request $request, RaporSiswa $rapor)
    {
        Gate::authorize('update', $rapor);

        $validated = $request->validate([
            'catatan_wali_kelas' => 'nullable|string',
            'narasi_capaian' => 'nullable|string',
            'rekomendasi' => 'nullable|string',
            'catatan_revisi' => 'nullable|string',
            'action_type' => 'nullable|in:draft,publish,revisi',
            'penilaians' => 'nullable|array',
            'penilaians.*.skala_capaian' => 'nullable|in:BB,MB,BSH,BSB',
            'penilaians.*.catatan_guru' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();

        DB::transaction(function () use ($rapor, $validated, $user, $request) {
            // 1. Simpan pembaruan penilaian siswa jika diisi
            if (!empty($validated['penilaians'])) {
                foreach ($validated['penilaians'] as $kegiatanId => $pData) {
                    if (!empty($pData['skala_capaian'])) {
                        PenilaianSiswa::updateOrCreate(
                            [
                                'siswa_id' => $rapor->siswa_id,
                                'kegiatan_id' => $kegiatanId,
                            ],
                            [
                                'guru_id' => $user->guru?->id ?? $rapor->kelas?->wali_kelas_id ?? 1,
                                'tanggal_penilaian' => Carbon::today()->toDateString(),
                                'skala_capaian' => $pData['skala_capaian'],
                                'catatan_guru' => $pData['catatan_guru'] ?? null,
                                'status' => 'final',
                            ]
                        );
                    }
                }
            }

            // 2. Sinkronkan presensi nyata dari tabel absensis
            $rapor->recalculatePresensi();

            // 3. Perbarui catatan naratif dan rekomendasi
            $rapor->catatan_wali_kelas = $validated['catatan_wali_kelas'] ?? $rapor->catatan_wali_kelas;
            $rapor->narasi_capaian = $validated['narasi_capaian'] ?? $rapor->narasi_capaian;
            $rapor->rekomendasi = $validated['rekomendasi'] ?? $rapor->rekomendasi;
            $rapor->updated_by = $user->id;

            $actionType = $validated['action_type'] ?? 'draft';

            // 4. Tangani alur Publikasi
            if ($actionType === 'publish') {
                Gate::authorize('publish', $rapor);

                $kegiatans = Kegiatan::where('kelas_id', $rapor->kelas_id)
                    ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
                    ->where('semester', $rapor->semester)
                    ->get();

                $penilaians = PenilaianSiswa::where('siswa_id', $rapor->siswa_id)
                    ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
                    ->get()
                    ->map(fn($p) => [
                        'kegiatan' => $p->kegiatan?->nama_kegiatan,
                        'skala' => $p->skala_capaian,
                        'catatan' => $p->catatan_guru,
                    ])->toArray();

                $snapshot = [
                    'total_hadir' => $rapor->total_hadir,
                    'total_sakit' => $rapor->total_sakit,
                    'total_izin' => $rapor->total_izin,
                    'total_alpa' => $rapor->total_alpa,
                    'catatan' => $rapor->catatan_wali_kelas,
                    'narasi_capaian' => $rapor->narasi_capaian,
                    'rekomendasi' => $rapor->rekomendasi,
                    'penilaian' => $penilaians,
                    'published_at' => now()->toIso8601String(),
                    'published_by' => $user->name,
                ];

                $rapor->status = 'sudah_dibagikan';
                $rapor->versi = $rapor->versi + 1;
                $rapor->tanggal_terbit = now();
                $rapor->published_by = $user->id;
                $rapor->data_snapshot = $snapshot;

                $rapor->tambahRiwayatRevisi(
                    $validated['catatan_revisi'] ?? "Publikasi rapor resmi versi {$rapor->versi}",
                    $user
                );
            } else {
                // Simpan Draft
                if ($rapor->status === 'sudah_dibagikan') {
                    // Jika rapor sudah pernah terbit dan diedit, catat revisi
                    $rapor->tambahRiwayatRevisi(
                        $validated['catatan_revisi'] ?? 'Pembaruan draft revisi rapor',
                        $user
                    );
                }
            }

            $rapor->save();

            AuditLog::log(
                'update',
                'rapor_siswas',
                $rapor->id,
                "Memperbarui rapor {$rapor->siswa?->nama_lengkap} (v{$rapor->versi})"
            );
        });

        return redirect()->route('rapor.show', $rapor->id)->with('success', 'Perubahan rapor berhasil disimpan.');
    }

    public function koreksiPresensi(Request $request, RaporSiswa $rapor)
    {
        Gate::authorize('koreksiPresensi', $rapor);

        $validated = $request->validate([
            'tanggal' => 'required|date',
            'status_hadir' => 'required|in:hadir,sakit,izin,alpa,alpha',
            'alasan_koreksi' => 'nullable|string|max:255',
        ]);

        $rawStatus = strtolower($validated['status_hadir']);
        $status = in_array($rawStatus, ['alpha', 'alpa']) ? 'alpa' : $rawStatus;
        $tanggal = $validated['tanggal'];
        $alasan = $validated['alasan_koreksi'] ?? 'Koreksi presensi melalui Rapor';
        $user = Auth::user();

        DB::transaction(function () use ($rapor, $tanggal, $status, $alasan, $user) {
            $absensi = Absensi::where('siswa_id', $rapor->siswa_id)
                ->whereDate('tanggal', $tanggal)
                ->first();

            $statusLama = $absensi ? $absensi->status_hadir : 'Belum diabsen';

            $sk = SiswaKelas::where('siswa_id', $rapor->siswa_id)->where('status', 'aktif')->latest()->first();

            if ($absensi) {
                $absensi->status_hadir = $status;
                $absensi->keterangan = "[Koreksi Rapor]: {$alasan}";
                $absensi->guru_id = $user->guru?->id ?? $rapor->kelas?->wali_kelas_id ?? 1;
                if ($sk) {
                    $absensi->siswa_kelas_id = $sk->id;
                }
                $absensi->save();
            } else {
                $absensi = Absensi::create([
                    'siswa_id' => $rapor->siswa_id,
                    'tanggal' => $tanggal,
                    'siswa_kelas_id' => $sk?->id,
                    'guru_id' => $user->guru?->id ?? $rapor->kelas?->wali_kelas_id ?? 1,
                    'status_hadir' => $status,
                    'keterangan' => "[Koreksi Rapor]: {$alasan}",
                ]);
            }

            // Hitung ulang presensi dari tabel absensis
            $rapor->recalculatePresensi();

            AuditLog::log(
                'update',
                'absensis',
                $absensi->id,
                "Koreksi presensi {$rapor->siswa?->nama_lengkap} tgl {$tanggal} ke {$status}"
            );
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Presensi berhasil dikoreksi dan rekapitulasi rapor telah disinkronkan.',
                'total_hadir' => $rapor->total_hadir,
                'total_sakit' => $rapor->total_sakit,
                'total_izin' => $rapor->total_izin,
                'total_alpa' => $rapor->total_alpa,
            ]);
        }

        return redirect()->back()->with(
            'success',
            "Presensi tanggal {$tanggal} berhasil dikoreksi menjadi " . ucfirst($status) . "."
        );
    }

    public function presensiList(RaporSiswa $rapor)
    {
        Gate::authorize('view', $rapor);

        $absensis = Absensi::where('siswa_id', $rapor->siswa_id)
            ->orderByDesc('tanggal')
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'tanggal' => $a->tanggal->toDateString(),
                'tanggal_formatted' => $a->tanggal->translatedFormat('d M Y'),
                'status_hadir' => $a->status_hadir,
                'status_label' => $a->label_status,
                'keterangan' => $a->keterangan ?? '-',
            ]);

        return response()->json([
            'success' => true,
            'absensis' => $absensis,
            'summary' => [
                'hadir' => $rapor->total_hadir,
                'sakit' => $rapor->total_sakit,
                'izin' => $rapor->total_izin,
                'alpa' => $rapor->total_alpa,
            ],
        ]);
    }

    public function revisi(Request $request, RaporSiswa $rapor)
    {
        Gate::authorize('revisi', $rapor);

        $validated = $request->validate([
            'catatan_revisi' => 'required|string|max:500',
        ]);

        $user = Auth::user();

        $rapor->tambahRiwayatRevisi("Membuka sesi revisi: " . $validated['catatan_revisi'], $user);
        $rapor->status = 'draft';
        $rapor->save();

        AuditLog::log(
            'update',
            'rapor_siswas',
            $rapor->id,
            "Membuka revisi rapor santri {$rapor->siswa?->nama_lengkap}"
        );

        return redirect()
            ->route('rapor.edit', $rapor->id)
            ->with('success', 'Rapor dibuka untuk revisi. Silakan lakukan pembaruan data.');
    }

    public function print(RaporSiswa $rapor)
    {
        Gate::authorize('view', $rapor);

        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran', 'publisher']);
        $siswa = $rapor->siswa;

        $kegiatans = Kegiatan::with('kategori')
            ->where('kelas_id', $rapor->kelas_id)
            ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
            ->where('semester', $rapor->semester)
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
                'nama' => $kegiatan->nama_kegiatan,
                'indikator' => $kegiatan->indikator_penilaian,
                'capaian' => $latestNilai?->skala_capaian ?? 'Belum Dinilai',
                'catatan' => $latestNilai?->catatan_guru ?? '-',
            ];
        }

        return view('rapor.print', compact('rapor', 'siswa', 'kategoriHasil'));
    }

    public function publish(Request $request, RaporSiswa $rapor)
    {
        Gate::authorize('publish', $rapor);

        // Bekukan snapshot saat dibagikan ke wali murid
        $kegiatans = Kegiatan::where('kelas_id', $rapor->kelas_id)
            ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
            ->where('semester', $rapor->semester)
            ->get();

        $penilaians = PenilaianSiswa::where('siswa_id', $rapor->siswa_id)
            ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
            ->get()
            ->map(fn($p) => [
                'kegiatan' => $p->kegiatan?->nama_kegiatan,
                'skala' => $p->skala_capaian,
                'catatan' => $p->catatan_guru,
            ])->toArray();

        // Hitung ulang presensi dari tabel absensis secara akurat
        $rapor->recalculatePresensi();

        $catatanWali = $request->input('catatan_wali_kelas', $rapor->catatan_wali_kelas);
        $narasiCapaian = $request->input('narasi_capaian', $rapor->narasi_capaian);
        $rekomendasi = $request->input('rekomendasi', $rapor->rekomendasi);
        $user = Auth::user();

        $snapshot = [
            'total_hadir' => $rapor->total_hadir,
            'total_sakit' => $rapor->total_sakit,
            'total_izin' => $rapor->total_izin,
            'total_alpa' => $rapor->total_alpa,
            'catatan' => $catatanWali,
            'narasi_capaian' => $narasiCapaian,
            'rekomendasi' => $rekomendasi,
            'penilaian' => $penilaians,
            'published_at' => now()->toIso8601String(),
            'published_by' => $user->name,
        ];

        $rapor->update([
            'status' => 'sudah_dibagikan',
            'tanggal_terbit' => now(),
            'versi' => $rapor->versi + 1,
            'published_by' => $user->id,
            'data_snapshot' => $snapshot,
            'catatan_wali_kelas' => $catatanWali,
            'narasi_capaian' => $narasiCapaian,
            'rekomendasi' => $rekomendasi,
        ]);

        $rapor->tambahRiwayatRevisi(
            $request->input('catatan_revisi', "Publikasi rapor resmi versi {$rapor->versi}"),
            $user
        );

        AuditLog::log(
            'update',
            'rapor_siswas',
            $rapor->id,
            "Menerbitkan rapor santri {$rapor->siswa?->nama_lengkap} v{$rapor->versi}"
        );

        return redirect()
            ->route('rapor.show', $rapor->id)
            ->with('success', "Rapor santri {$rapor->siswa?->nama_lengkap} berhasil dipublikasikan!");
    }
}

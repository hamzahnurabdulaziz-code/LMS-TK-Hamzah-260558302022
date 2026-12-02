<?php

namespace App\Livewire\Actions;

use App\Models\RaporSiswa;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\Kegiatan;
use App\Models\PenilaianSiswa;
use App\Models\Absensi;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RaporAction
{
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
        $semester = RaporSiswa::normalizeSemester($validated['semester']);

        $rapor = RaporSiswa::firstOrNew([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $taId,
            'semester' => $semester,
        ]);

        if (!$rapor->exists) {
            $rapor->status = RaporSiswa::STATUS_DRAFT;
            $rapor->versi = 1;
            $rapor->total_hadir = 0;
            $rapor->total_sakit = 0;
            $rapor->total_izin = 0;
            $rapor->total_alpa = 0;
            $rapor->save();
        }

        $rapor->load('tahunAjaran');
        $rapor->recalculatePresensi();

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

        DB::transaction(function () use ($rapor, $validated, $user) {
            if (!empty($validated['penilaians'])) {
                foreach ($validated['penilaians'] as $kegiatanId => $pData) {
                    if (!empty($pData['skala_capaian'])) {
                        PenilaianSiswa::updateOrCreate(
                            [
                                'siswa_id' => $rapor->siswa_id,
                                'kegiatan_id' => $kegiatanId,
                            ],
                            [
                                'guru_id' => $user->guru?->id ?? $rapor->kelas?->wali_kelas_id ?? \App\Models\Guru::first()?->id,
                                'tanggal_penilaian' => Carbon::today()->toDateString(),
                                'skala_capaian' => $pData['skala_capaian'],
                                'catatan_guru' => $pData['catatan_guru'] ?? null,
                                'status' => 'final',
                            ]
                        );
                    }
                }
            }

            $rapor->recalculatePresensi();

            $rapor->catatan_wali_kelas = $validated['catatan_wali_kelas'] ?? $rapor->catatan_wali_kelas;
            $rapor->narasi_capaian = $validated['narasi_capaian'] ?? $rapor->narasi_capaian;
            $rapor->rekomendasi = $validated['rekomendasi'] ?? $rapor->rekomendasi;
            $rapor->updated_by = $user->id;

            $actionType = $validated['action_type'] ?? 'draft';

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
                if ($rapor->status === 'sudah_dibagikan') {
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

            $sk = SiswaKelas::where('siswa_id', $rapor->siswa_id)->where('status', 'aktif')->latest()->first();

            if ($absensi) {
                $absensi->status_hadir = $status;
                $absensi->keterangan = "[Koreksi Rapor]: {$alasan}";
                $absensi->guru_id = $user->guru?->id ?? $rapor->kelas?->wali_kelas_id ?? \App\Models\Guru::first()?->id;
                if ($sk) {
                    $absensi->siswa_kelas_id = $sk->id;
                }
                $absensi->save();
            } else {
                $absensi = Absensi::create([
                    'siswa_id' => $rapor->siswa_id,
                    'tanggal' => $tanggal,
                    'siswa_kelas_id' => $sk?->id,
                    'guru_id' => $user->guru?->id ?? $rapor->kelas?->wali_kelas_id ?? \App\Models\Guru::first()?->id,
                    'status_hadir' => $status,
                    'keterangan' => "[Koreksi Rapor]: {$alasan}",
                ]);
            }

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

        DB::transaction(function () use ($rapor, $request) {
            $lockedRapor = RaporSiswa::lockForUpdate()->findOrFail($rapor->id);
            $lockedRapor->load(['tahunAjaran', 'siswa']);

            $kegiatans = Kegiatan::where('kelas_id', $lockedRapor->kelas_id)
                ->where('tahun_ajaran_id', $lockedRapor->tahun_ajaran_id)
                ->whereIn('semester', RaporSiswa::semesterVariants($lockedRapor->semester))
                ->get();

            $penilaians = PenilaianSiswa::with('kegiatan')
                ->where('siswa_id', $lockedRapor->siswa_id)
                ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
                ->get()
                ->map(fn ($p) => [
                    'kegiatan' => $p->kegiatan?->nama_kegiatan,
                    'skala' => $p->skala_capaian,
                    'catatan' => $p->catatan_guru,
                ])->toArray();

            $lockedRapor->recalculatePresensi();

            $catatanWali = $request->input('catatan_wali_kelas', $lockedRapor->catatan_wali_kelas);
            $narasiCapaian = $request->input('narasi_capaian', $lockedRapor->narasi_capaian);
            $rekomendasi = $request->input('rekomendasi', $lockedRapor->rekomendasi);
            $user = Auth::user();

            $snapshot = [
                'total_hadir' => $lockedRapor->total_hadir,
                'total_sakit' => $lockedRapor->total_sakit,
                'total_izin' => $lockedRapor->total_izin,
                'total_alpa' => $lockedRapor->total_alpa,
                'catatan' => $catatanWali,
                'narasi_capaian' => $narasiCapaian,
                'rekomendasi' => $rekomendasi,
                'penilaian' => $penilaians,
                'published_at' => now()->toIso8601String(),
                'published_by' => $user?->name ?? 'Dewan Guru',
            ];

            $lockedRapor->update([
                'status' => RaporSiswa::STATUS_PUBLISHED,
                'tanggal_terbit' => now(),
                'versi' => $lockedRapor->versi + 1,
                'published_by' => $user?->id,
                'data_snapshot' => $snapshot,
                'catatan_wali_kelas' => $catatanWali,
                'narasi_capaian' => $narasiCapaian,
                'rekomendasi' => $rekomendasi,
            ]);

            $lockedRapor->tambahRiwayatRevisi(
                $request->input('catatan_revisi', "Publikasi rapor resmi versi {$lockedRapor->versi}"),
                $user
            );

            AuditLog::log(
                'update',
                'rapor_siswas',
                $lockedRapor->id,
                "Menerbitkan rapor santri {$lockedRapor->siswa?->nama_lengkap} v{$lockedRapor->versi}"
            );
        });

        return redirect()
            ->route('rapor.show', $rapor->id)
            ->with('success', "Rapor santri {$rapor->siswa?->nama_lengkap} berhasil dipublikasikan!");
    }
}

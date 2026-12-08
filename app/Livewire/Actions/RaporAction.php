<?php

namespace App\Livewire\Actions;

use App\Models\RaporSiswa;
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
        $kelasId = (int) $validated['kelas_id'];
        $taId = (int) $validated['tahun_ajaran_id'];
        $semester = RaporSiswa::normalizeSemester($validated['semester']);
        $user = Auth::user();

        $kelas = \App\Models\Kelas::findOrFail($kelasId);
        if ($user && !$user->isAdmin() && (int) $kelas->wali_kelas_id !== (int) $user->guru?->id) {
            abort(403, 'Anda hanya dapat membuat rapor untuk kelas yang Anda ampu.');
        }

        if ($kelas->tahun_ajaran_id && (int) $kelas->tahun_ajaran_id !== $taId) {
            abort(422, 'Kelas yang dipilih tidak sesuai dengan tahun ajaran tersebut.');
        }

        $inClass = ((int) $siswa->kelas_id === $kelasId)
            || SiswaKelas::where('siswa_id', $siswa->id)
                ->where('kelas_id', $kelasId)
                ->exists();
        if (!$inClass) {
            abort(422, 'Santri tidak terdaftar pada rombel/kelas yang dipilih.');
        }

        $rapor = DB::transaction(function () use ($siswa, $kelasId, $taId, $semester) {
            $existing = RaporSiswa::lockForUpdate()
                ->where('siswa_id', $siswa->id)
                ->where('kelas_id', $kelasId)
                ->where('tahun_ajaran_id', $taId)
                ->whereIn('semester', RaporSiswa::semesterVariants($semester))
                ->first();

            if ($existing) {
                if ($existing->semester !== $semester) {
                    $existing->semester = $semester;
                    $existing->save();
                }
                return $existing;
            }

            return RaporSiswa::create([
                'siswa_id' => $siswa->id,
                'kelas_id' => $kelasId,
                'tahun_ajaran_id' => $taId,
                'semester' => $semester,
                'status' => RaporSiswa::STATUS_DRAFT,
                'versi' => 1,
                'total_hadir' => 0,
                'total_sakit' => 0,
                'total_izin' => 0,
                'total_alpa' => 0,
            ]);
        });

        if ($rapor->wasRecentlyCreated || !$rapor->isPublished()) {
            $rapor->load('tahunAjaran');
            $rapor->recalculatePresensi();
        }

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
            $rapor = RaporSiswa::lockForUpdate()->findOrFail($rapor->id);
            $rapor->loadMissing(['kelas', 'tahunAjaran', 'siswa']);

            if (!empty($validated['penilaians'])) {
                $allowedKegiatanIds = Kegiatan::where('kelas_id', $rapor->kelas_id)
                    ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
                    ->whereIn('semester', RaporSiswa::semesterVariants($rapor->semester))
                    ->where('status', 'aktif')
                    ->pluck('id')
                    ->flip();
                $defaultGuruId = $user->guru?->id
                    ?? $rapor->kelas?->wali_kelas_id
                    ?? Kegiatan::whereIn('id', $allowedKegiatanIds->keys())->whereNotNull('guru_id')->value('guru_id');
                $todayStr = Carbon::today()->toDateString();
                $skId = SiswaKelas::where('siswa_id', $rapor->siswa_id)
                    ->where('kelas_id', $rapor->kelas_id)
                    ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
                    ->orderByDesc('id')
                    ->value('id');

                $requestedKegiatanIds = collect($validated['penilaians'])
                    ->keys()
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn (int $id) => $allowedKegiatanIds->has($id))
                    ->values()
                    ->all();

                $existingFinals = empty($requestedKegiatanIds)
                    ? collect()
                    : PenilaianSiswa::where('siswa_id', $rapor->siswa_id)
                        ->whereIn('kegiatan_id', $requestedKegiatanIds)
                        ->where('status', 'final')
                        ->orderByDesc('tanggal_penilaian')
                        ->orderByDesc('id')
                        ->lockForUpdate()
                        ->get()
                        ->groupBy('kegiatan_id')
                        ->map(fn ($rows) => $rows->first());

                foreach ($validated['penilaians'] as $kegiatanId => $pData) {
                    $kegIdInt = (int) $kegiatanId;
                    if (!$allowedKegiatanIds->has($kegIdInt)) {
                        continue;
                    }
                    if (!empty($pData['skala_capaian'])) {
                        $existingFinal = $existingFinals->get($kegIdInt);

                        if ($existingFinal) {
                            $existingFinal->update([
                                'guru_id' => $defaultGuruId ?? $existingFinal->guru_id,
                                'siswa_kelas_id' => $skId ?? $existingFinal->siswa_kelas_id,
                                'skala_capaian' => $pData['skala_capaian'],
                                'catatan_guru' => $pData['catatan_guru'] ?? null,
                            ]);
                        } else {
                            PenilaianSiswa::create([
                                'siswa_id' => $rapor->siswa_id,
                                'kegiatan_id' => $kegIdInt,
                                'guru_id' => $defaultGuruId,
                                'siswa_kelas_id' => $skId,
                                'tanggal_penilaian' => $todayStr,
                                'skala_capaian' => $pData['skala_capaian'],
                                'catatan_guru' => $pData['catatan_guru'] ?? null,
                                'status' => 'final',
                            ]);
                        }
                    }
                }
            }

            $rapor->recalculatePresensi();

            if (array_key_exists('catatan_wali_kelas', $validated)) {
                $rapor->catatan_wali_kelas = $validated['catatan_wali_kelas'];
            }
            if (array_key_exists('narasi_capaian', $validated)) {
                $rapor->narasi_capaian = $validated['narasi_capaian'];
            }
            if (array_key_exists('rekomendasi', $validated)) {
                $rapor->rekomendasi = $validated['rekomendasi'];
            }
            $rapor->updated_by = $user->id;

            $actionType = $validated['action_type'] ?? 'draft';

            if ($actionType === 'publish') {
                Gate::authorize('publish', $rapor);

                $hadPublishedHistory = $rapor->tanggal_terbit !== null;
                $rapor->status = RaporSiswa::STATUS_PUBLISHED;
                $rapor->versi = $hadPublishedHistory ? ((int) $rapor->versi + 1) : max(1, (int) $rapor->versi);
                $rapor->tanggal_terbit = now();
                $rapor->published_by = $user->id;
                $rapor->data_snapshot = $rapor->buildDataSnapshot($user);

                $rapor->tambahRiwayatRevisi(
                    $validated['catatan_revisi'] ?? "Publikasi rapor resmi versi {$rapor->versi}",
                    $user
                );
            } elseif ($actionType === 'revisi') {
                Gate::authorize('revisi', $rapor);

                $rapor->status = RaporSiswa::STATUS_DRAFT;
                $rapor->tambahRiwayatRevisi(
                    $validated['catatan_revisi'] ?? 'Membuka sesi revisi rapor ke mode draft',
                    $user
                );
            } else {
                // Jika rapor sebelumnya sudah terpublikasi lalu diedit sebagai draft, transisikan ke mode draft revisi
                // agar kolom live tidak menyimpang dari data_snapshot resmi milik wali murid.
                if ($rapor->isPublished()) {
                    Gate::authorize('revisi', $rapor);
                    $rapor->status = RaporSiswa::STATUS_DRAFT;
                    $rapor->tambahRiwayatRevisi(
                        filled($validated['catatan_revisi'] ?? null)
                            ? (string) $validated['catatan_revisi']
                            : 'Menyimpan perubahan ke mode draf revisi rapor',
                        $user
                    );
                } else {
                    $rapor->save();
                }
            }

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
        $tanggal = Carbon::parse($validated['tanggal'])->toDateString();
        $alasan = $validated['alasan_koreksi'] ?? 'Koreksi presensi melalui Rapor';
        $user = Auth::user();

        $range = $rapor->getSemesterDateRange();
        if ($range !== null && ($tanggal < $range['start_date'] || $tanggal > $range['end_date'])) {
            $msg = "Tanggal koreksi berada di luar rentang Semester {$range['semester']} tahun ajaran rapor ({$range['start_date']} s.d. {$range['end_date']}).";
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->withErrors(['tanggal' => $msg]);
        }

        $updatedCounts = DB::transaction(function () use ($rapor, $tanggal, $status, $alasan, $user) {
            $lockedRapor = RaporSiswa::lockForUpdate()->with(['tahunAjaran', 'kelas', 'siswa'])->findOrFail($rapor->id);

            $absensi = Absensi::where('siswa_id', $lockedRapor->siswa_id)
                ->where('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            $sk = SiswaKelas::where('siswa_id', $lockedRapor->siswa_id)
                ->where('kelas_id', $lockedRapor->kelas_id)
                ->where('tahun_ajaran_id', $lockedRapor->tahun_ajaran_id)
                ->orderByDesc('id')
                ->first()
                ?? SiswaKelas::where('siswa_id', $lockedRapor->siswa_id)->where('status', 'aktif')->orderByDesc('id')->first();

            if ($absensi) {
                $absensi->status_hadir = $status;
                $absensi->keterangan = "[Koreksi Rapor]: {$alasan}";
                $absensi->guru_id = $user->guru?->id ?? $lockedRapor->kelas?->wali_kelas_id;
                if ($sk) {
                    $absensi->siswa_kelas_id = $sk->id;
                }
                $absensi->save();
            } else {
                $absensi = Absensi::create([
                    'siswa_id' => $lockedRapor->siswa_id,
                    'tanggal' => $tanggal,
                    'siswa_kelas_id' => $sk?->id,
                    'guru_id' => $user->guru?->id ?? $lockedRapor->kelas?->wali_kelas_id,
                    'status_hadir' => $status,
                    'keterangan' => "[Koreksi Rapor]: {$alasan}",
                ]);
            }

            $lockedRapor->recalculatePresensi();
            if ($lockedRapor->isPublished()) {
                $lockedRapor->versi = ((int) $lockedRapor->versi) + 1;
                $snapshot = $lockedRapor->data_snapshot ?? $lockedRapor->buildDataSnapshot($user);
                $snapshot['total_hadir'] = $lockedRapor->total_hadir;
                $snapshot['total_sakit'] = $lockedRapor->total_sakit;
                $snapshot['total_izin'] = $lockedRapor->total_izin;
                $snapshot['total_alpa'] = $lockedRapor->total_alpa;
                $lockedRapor->data_snapshot = $snapshot;
                $lockedRapor->tambahRiwayatRevisi("Koreksi presensi tgl {$tanggal} menjadi {$status}: {$alasan}", $user);
            } else {
                $lockedRapor->tambahRiwayatRevisi("Koreksi presensi draf tgl {$tanggal} menjadi {$status}: {$alasan}", $user);
            }

            AuditLog::log(
                'update',
                'absensis',
                $absensi->id,
                "Koreksi presensi {$lockedRapor->siswa?->nama_lengkap} tgl {$tanggal} ke {$status}"
            );

            return [
                'total_hadir' => $lockedRapor->total_hadir,
                'total_sakit' => $lockedRapor->total_sakit,
                'total_izin' => $lockedRapor->total_izin,
                'total_alpa' => $lockedRapor->total_alpa,
            ];
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Presensi berhasil dikoreksi dan rekapitulasi rapor telah disinkronkan.',
                'total_hadir' => $updatedCounts['total_hadir'],
                'total_sakit' => $updatedCounts['total_sakit'],
                'total_izin' => $updatedCounts['total_izin'],
                'total_alpa' => $updatedCounts['total_alpa'],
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

        $range = $rapor->getSemesterDateRange();
        $absensiQuery = Absensi::where('siswa_id', $rapor->siswa_id);
        if ($range !== null) {
            $absensiQuery->whereBetween('tanggal', [$range['start_date'], $range['end_date']]);
        }

        $absensis = $absensiQuery
            ->orderByDesc('tanggal')
            ->limit(250)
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

        DB::transaction(function () use ($rapor, $validated, $user) {
            $lockedRapor = RaporSiswa::lockForUpdate()->findOrFail($rapor->id);
            $lockedRapor->status = RaporSiswa::STATUS_DRAFT;
            $lockedRapor->updated_by = $user?->id;
            $lockedRapor->tambahRiwayatRevisi("Membuka sesi revisi: " . $validated['catatan_revisi'], $user);

            AuditLog::log(
                'update',
                'rapor_siswas',
                $lockedRapor->id,
                "Membuka revisi rapor santri {$lockedRapor->siswa?->nama_lengkap}"
            );
        });

        return redirect()
            ->route('rapor.edit', $rapor->id)
            ->with('success', 'Rapor dibuka untuk revisi. Silakan lakukan pembaruan data.');
    }

    public function print(RaporSiswa $rapor)
    {
        Gate::authorize('view', $rapor);

        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran', 'publisher']);
        $siswa = $rapor->siswa;

        $kategoriHasil = [];
        if ($rapor->isPublished() && !empty($rapor->data_snapshot)) {
            $snapshot = $rapor->data_snapshot;
            $rapor->total_hadir = $snapshot['total_hadir'] ?? $rapor->total_hadir;
            $rapor->total_sakit = $snapshot['total_sakit'] ?? $rapor->total_sakit;
            $rapor->total_izin = $snapshot['total_izin'] ?? $rapor->total_izin;
            $rapor->total_alpa = $snapshot['total_alpa'] ?? $rapor->total_alpa;
            $rapor->catatan_wali_kelas = $snapshot['catatan'] ?? $rapor->catatan_wali_kelas;
            $rapor->narasi_capaian = $snapshot['narasi_capaian'] ?? $rapor->narasi_capaian;
            $rapor->rekomendasi = $snapshot['rekomendasi'] ?? $rapor->rekomendasi;

            foreach (($snapshot['penilaian'] ?? []) as $item) {
                $katNama = $item['kategori'] ?? 'Kegiatan Umum';
                $kategoriHasil[$katNama][] = [
                    'nama' => $item['kegiatan'] ?? '-',
                    'indikator' => $item['indikator'] ?? '-',
                    'capaian' => $item['skala'] ?? 'Belum Dinilai',
                    'catatan' => $item['catatan'] ?? '-',
                ];
            }
        } else {
            $kegiatans = Kegiatan::with('kategori')
                ->where('kelas_id', $rapor->kelas_id)
                ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
                ->whereIn('semester', RaporSiswa::semesterVariants($rapor->semester))
                ->where('status', 'aktif')
                ->get();

            $penilaians = PenilaianSiswa::where('siswa_id', $siswa->id)
                ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
                ->where('status', 'final')
                ->orderByDesc('tanggal_penilaian')
                ->orderByDesc('id')
                ->get();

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
        }

        return view('rapor.print', compact('rapor', 'siswa', 'kategoriHasil'));
    }

    public function publish(Request $request, RaporSiswa $rapor)
    {
        Gate::authorize('publish', $rapor);

        $validated = $request->validate([
            'catatan_wali_kelas' => 'nullable|string',
            'narasi_capaian' => 'nullable|string',
            'rekomendasi' => 'nullable|string',
            'catatan_revisi' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($rapor, $validated) {
            $lockedRapor = RaporSiswa::lockForUpdate()->findOrFail($rapor->id);
            $lockedRapor->load(['tahunAjaran', 'siswa']);
            $lockedRapor->recalculatePresensi();

            $catatanWali = $validated['catatan_wali_kelas'] ?? $lockedRapor->catatan_wali_kelas;
            $narasiCapaian = $validated['narasi_capaian'] ?? $lockedRapor->narasi_capaian;
            $rekomendasi = $validated['rekomendasi'] ?? $lockedRapor->rekomendasi;
            $user = Auth::user();

            $lockedRapor->catatan_wali_kelas = $catatanWali;
            $lockedRapor->narasi_capaian = $narasiCapaian;
            $lockedRapor->rekomendasi = $rekomendasi;

            $snapshot = $lockedRapor->buildDataSnapshot($user);

            $hadPublishedHistory = $lockedRapor->tanggal_terbit !== null;
            $nextVersi = $hadPublishedHistory ? ((int) $lockedRapor->versi + 1) : max(1, (int) $lockedRapor->versi);

            $lockedRapor->update([
                'status' => RaporSiswa::STATUS_PUBLISHED,
                'tanggal_terbit' => now(),
                'versi' => $nextVersi,
                'published_by' => $user?->id,
                'data_snapshot' => $snapshot,
                'catatan_wali_kelas' => $catatanWali,
                'narasi_capaian' => $narasiCapaian,
                'rekomendasi' => $rekomendasi,
            ]);

            $lockedRapor->tambahRiwayatRevisi(
                $validated['catatan_revisi'] ?? "Publikasi rapor resmi versi {$lockedRapor->versi}",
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

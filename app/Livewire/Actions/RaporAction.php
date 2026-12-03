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
        $kelasId = (int) $validated['kelas_id'];
        $taId = (int) $validated['tahun_ajaran_id'];
        $semester = RaporSiswa::normalizeSemester($validated['semester']);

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
            $rapor = RaporSiswa::lockForUpdate()->findOrFail($rapor->id);
            $rapor->loadMissing(['kelas', 'tahunAjaran', 'siswa']);

            if (!empty($validated['penilaians'])) {
                $allowedKegiatanIds = Kegiatan::where('kelas_id', $rapor->kelas_id)
                    ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
                    ->pluck('id')
                    ->flip();
                $defaultGuruId = $user->guru?->id ?? $rapor->kelas?->wali_kelas_id ?? \App\Models\Guru::value('id');
                $todayStr = Carbon::today()->toDateString();

                foreach ($validated['penilaians'] as $kegiatanId => $pData) {
                    if (!$allowedKegiatanIds->has((int) $kegiatanId)) {
                        continue;
                    }
                    if (!empty($pData['skala_capaian'])) {
                        PenilaianSiswa::updateOrCreate(
                            [
                                'siswa_id' => $rapor->siswa_id,
                                'kegiatan_id' => (int) $kegiatanId,
                            ],
                            [
                                'guru_id' => $defaultGuruId,
                                'tanggal_penilaian' => $todayStr,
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

                $hadPublishedHistory = $rapor->tanggal_terbit !== null || !empty($rapor->riwayat_revisi);
                $rapor->status = RaporSiswa::STATUS_PUBLISHED;
                $rapor->versi = $hadPublishedHistory ? ($rapor->versi + 1) : max(1, (int) $rapor->versi);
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
                if ($rapor->isPublished()) {
                    $rapor->versi = $rapor->versi + 1;
                    $rapor->data_snapshot = $rapor->buildDataSnapshot($user);
                    $rapor->tambahRiwayatRevisi(
                        $validated['catatan_revisi'] ?? 'Pembaruan revisi rapor terpublikasi',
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
            if ($rapor->isPublished()) {
                $rapor->data_snapshot = $rapor->buildDataSnapshot($user);
                $rapor->save();
            }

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
            $lockedRapor->recalculatePresensi();

            $catatanWali = $request->input('catatan_wali_kelas', $lockedRapor->catatan_wali_kelas);
            $narasiCapaian = $request->input('narasi_capaian', $lockedRapor->narasi_capaian);
            $rekomendasi = $request->input('rekomendasi', $lockedRapor->rekomendasi);
            $user = Auth::user();

            $lockedRapor->catatan_wali_kelas = $catatanWali;
            $lockedRapor->narasi_capaian = $narasiCapaian;
            $lockedRapor->rekomendasi = $rekomendasi;

            $snapshot = $lockedRapor->buildDataSnapshot($user);

            $hadPublishedHistory = $lockedRapor->tanggal_terbit !== null || !empty($lockedRapor->riwayat_revisi);
            $nextVersi = $hadPublishedHistory ? ($lockedRapor->versi + 1) : max(1, (int) $lockedRapor->versi);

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

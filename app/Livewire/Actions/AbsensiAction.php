<?php

namespace App\Livewire\Actions;

use App\Models\Absensi;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Notifikasi;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AbsensiAction
{
    public function index(Request $request)
    {
        $selectedDate = $request->input('tanggal', Carbon::today()->toDateString());
        $selectedKelasId = $request->input('kelas_id');
        $selectedStatus = $request->input('status');

        $kelas = Kelas::orderBy('nama_kelas')->get();

        $siswasQuery = Siswa::with(['kelasModel', 'absensis' => function ($q) use ($selectedDate) {
            $q->where('tanggal', $selectedDate);
        }]);

        if ($selectedKelasId) {
            $siswasQuery->where('kelas_id', $selectedKelasId);
        }

        $allSiswas = $siswasQuery->orderBy('nama_lengkap')->limit(500)->get();

        $totalSiswaCount = $allSiswas->count();
        $hadirCount = 0;
        $sakitCount = 0;
        $izinCount = 0;
        $alpaCount = 0;

        foreach ($allSiswas as $item) {
            $st = strtolower((string) ($item->absensis->first()?->status_hadir ?? ''));
            if ($st === 'hadir') {
                $hadirCount++;
            } elseif ($st === 'sakit') {
                $sakitCount++;
            } elseif ($st === 'izin') {
                $izinCount++;
            } elseif (in_array($st, ['alpa', 'alpha'], true)) {
                $alpaCount++;
            }
        }

        $siswas = $allSiswas;
        if ($selectedStatus) {
            $siswas = $allSiswas->filter(function ($s) use ($selectedStatus) {
                $absen = $s->absensis->first();
                $stat = $absen ? strtolower($absen->status_hadir) : 'belum_absen';
                if (in_array(strtolower($selectedStatus), ['alpa', 'alpha'])) {
                    return in_array($stat, ['alpa', 'alpha']);
                }
                return $stat === strtolower($selectedStatus);
            });
        }

        return view('absensi.index', compact(
            'siswas',
            'kelas',
            'selectedDate',
            'selectedKelasId',
            'selectedStatus',
            'totalSiswaCount',
            'hadirCount',
            'sakitCount',
            'izinCount',
            'alpaCount'
        ));
    }

    public function storeBatch(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'kehadiran' => 'required|array',
            'kehadiran.*.status' => 'required|in:hadir,sakit,izin,alpa,alpha',
            'kehadiran.*.keterangan' => 'nullable|string|max:255',
        ]);

        $tanggal = Carbon::parse($validated['tanggal'])
            ->timezone(config('app.timezone', 'Asia/Jakarta'))
            ->toDateString();
        $tglFormatted = Carbon::parse($tanggal)->translatedFormat('l, d F Y');
        $currentUser = Auth::user();
        $guruId = $currentUser?->guru?->id;

        $siswaIds = array_map('intval', array_keys($validated['kehadiran']));

        $countHadir = 0;
        $countIzin = 0;
        $countAlpa = 0;
        $countSakit = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $validated,
            $siswaIds,
            $tanggal,
            $tglFormatted,
            $currentUser,
            $guruId,
            &$countHadir,
            &$countIzin,
            &$countAlpa,
            &$countSakit
        ) {
            $siswas = Siswa::with(['walis', 'kelasModel'])->whereIn('id', $siswaIds)->get()->keyBy('id');

            if ($currentUser && !$currentUser->isAdmin()) {
                if (!$currentUser->guru) {
                    abort(403, 'Akun Anda belum terhubung dengan profil Guru yang aktif.');
                }
                foreach ($siswas as $siswaCheck) {
                    if ((int) ($siswaCheck->kelasModel?->wali_kelas_id ?? 0) !== (int) $currentUser->guru->id) {
                        abort(403, 'Anda hanya berwenang mengisi presensi santri pada kelas yang Anda ampu.');
                    }
                }
            }
            $activeSiswaKelas = \App\Models\SiswaKelas::whereIn('siswa_id', $siswaIds)
                ->where('status', 'aktif')
                ->orderByDesc('id')
                ->get()
                ->unique('siswa_id')
                ->keyBy('siswa_id');

            $existingMap = Absensi::whereIn('siswa_id', $siswaIds)
                ->where('tanggal', $tanggal)
                ->lockForUpdate()
                ->get()
                ->keyBy('siswa_id');

            $now = now();
            $toInsert = [];
            $notifsToInsert = [];

            foreach ($validated['kehadiran'] as $rawSiswaId => $data) {
                $siswaId = (int) $rawSiswaId;
                $siswa = $siswas->get($siswaId);
                if (!$siswa) {
                    continue;
                }

                $rawStatus = strtolower($data['status']);
                $status = in_array($rawStatus, ['alpha', 'alpa'], true) ? 'alpa' : $rawStatus;
                $keterangan = !empty($data['keterangan']) ? trim($data['keterangan']) : null;
                $sk = $activeSiswaKelas->get($siswaId);

                $existing = $existingMap->get($siswaId);
                if ($existing) {
                    $existing->update([
                        'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                        'guru_id' => $guruId ?? $existing->guru_id,
                        'status_hadir' => $status,
                        'keterangan' => $keterangan,
                    ]);
                } else {
                    $toInsert[] = [
                        'siswa_id' => $siswaId,
                        'siswa_kelas_id' => $sk?->id,
                        'guru_id' => $guruId,
                        'tanggal' => $tanggal,
                        'status_hadir' => $status,
                        'keterangan' => $keterangan,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($status === 'hadir') {
                    $countHadir++;
                } elseif ($status === 'izin') {
                    $countIzin++;
                } elseif ($status === 'alpa') {
                    $countAlpa++;
                } elseif ($status === 'sakit') {
                    $countSakit++;
                }

                if ($siswa->walis->isNotEmpty()) {
                    foreach ($siswa->walis as $wali) {
                        $judul = '';
                        $isi = '';

                        if ($status === 'hadir') {
                            $judul = "Presensi: {$siswa->nama_lengkap} Hadir di Sekolah";
                            $isi = "Alhamdulillah, ananda {$siswa->nama_lengkap} tercatat HADIR pada hari {$tglFormatted}." . ($keterangan ? " Catatan: {$keterangan}" : '');
                        } elseif ($status === 'izin') {
                            $judul = "Presensi: {$siswa->nama_lengkap} Tercatat Izin";
                            $isi = "Catatan kehadiran ananda {$siswa->nama_lengkap} pada hari {$tglFormatted} tercatat IZIN." . ($keterangan ? " Keterangan: {$keterangan}" : '');
                        } elseif ($status === 'alpa') {
                            $judul = "Peringatan: {$siswa->nama_lengkap} Tercatat Alpha (Tidak Hadir)";
                            $isi = "Pemberitahuan: Ananda {$siswa->nama_lengkap} tercatat ALPHA (tidak hadir tanpa keterangan) pada hari {$tglFormatted}. Mohon konfirmasi ke pihak sekolah/wali kelas jika berhalangan.";
                        } elseif ($status === 'sakit') {
                            $judul = "Presensi: {$siswa->nama_lengkap} Tercatat Sakit";
                            $isi = "Catatan kehadiran ananda {$siswa->nama_lengkap} pada hari {$tglFormatted} tercatat SAKIT." . ($keterangan ? " Keterangan: {$keterangan}" : '') . ' Syafakallah, semoga lekas sehat kembali.';
                        }

                        $notifsToInsert[] = [
                            'user_id' => $currentUser?->id,
                            'wali_murid_id' => $wali->id,
                            'judul' => $judul,
                            'isi' => $isi,
                            'dibaca_pada' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            if (!empty($toInsert)) {
                Absensi::insert($toInsert);
            }

            if (!empty($notifsToInsert)) {
                foreach (array_chunk($notifsToInsert, 200) as $chunk) {
                    Notifikasi::insert($chunk);
                }
            }
        });

        $summaryMsg = "Presensi {$tglFormatted} berhasil disimpan! (Hadir: {$countHadir}, Izin: {$countIzin}, Alpha: {$countAlpa}, Sakit: {$countSakit}). Notifikasi otomatis telah dikirim ke orang tua santri.";

        AuditLog::log('update', 'absensis', null, "Input/update batch presensi tanggal {$tglFormatted} (Hadir: {$countHadir}, Izin: {$countIzin}, Alpha: {$countAlpa}, Sakit: {$countSakit})");

        return redirect()->back()->with('success', $summaryMsg);
    }
}

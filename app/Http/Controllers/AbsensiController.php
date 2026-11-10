<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AbsensiController extends Controller
{
    public function index(Request $request)
    {
        $selectedDate = $request->input('tanggal', Carbon::today()->toDateString());
        $selectedKelasId = $request->input('kelas_id');
        $selectedStatus = $request->input('status'); // hadir, sakit, izin, alpa, alpha

        $kelas = Kelas::orderBy('nama_kelas')->get();

        $siswasQuery = Siswa::with(['kelasModel', 'absensis' => function ($q) use ($selectedDate) {
            $q->where('tanggal', $selectedDate);
        }]);

        if ($selectedKelasId) {
            $siswasQuery->where('kelas_id', $selectedKelasId);
        }

        $allSiswas = $siswasQuery->orderBy('nama_lengkap')->get();

        // Rekapitulasi status hari terpilih
        $rekapQuery = Absensi::where('tanggal', $selectedDate);
        if ($selectedKelasId) {
            $rekapQuery->whereHas('siswa', function ($q) use ($selectedKelasId) {
                $q->where('kelas_id', $selectedKelasId);
            });
        }

        $totalSiswaCount = $allSiswas->count();
        $hadirCount = (clone $rekapQuery)->where('status_hadir', 'hadir')->count();
        $sakitCount = (clone $rekapQuery)->where('status_hadir', 'sakit')->count();
        $izinCount = (clone $rekapQuery)->where('status_hadir', 'izin')->count();
        $alpaCount = (clone $rekapQuery)->whereIn('status_hadir', ['alpa', 'alpha'])->count();

        // Filter list siswa jika tombol filter status diklik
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

        $tanggal = $validated['tanggal'];
        $tglFormatted = Carbon::parse($tanggal)->translatedFormat('l, d F Y');
        $currentUser = Auth::user();

        $countHadir = 0;
        $countIzin = 0;
        $countAlpa = 0;
        $countSakit = 0;

        foreach ($validated['kehadiran'] as $siswaId => $data) {
            $rawStatus = strtolower($data['status']);
            $status = in_array($rawStatus, ['alpha', 'alpa']) ? 'alpa' : $rawStatus;
            $keterangan = !empty($data['keterangan']) ? trim($data['keterangan']) : null;

            // Cari siswa_kelas_id aktif
            $sk = \App\Models\SiswaKelas::where('siswa_id', $siswaId)->where('status', 'aktif')->latest()->first();
            $guruId = $currentUser->guru?->id;

            // Cegah duplikasi presensi pada tanggal yang sama menggunakan whereDate
            $existing = Absensi::where('siswa_id', $siswaId)
                ->whereDate('tanggal', $tanggal)
                ->first();

            if ($existing) {
                $existing->update([
                    'siswa_kelas_id' => $sk?->id ?? $existing->siswa_kelas_id,
                    'guru_id' => $guruId ?? $existing->guru_id,
                    'status_hadir' => $status,
                    'keterangan' => $keterangan,
                ]);
            } else {
                Absensi::create([
                    'siswa_id' => $siswaId,
                    'siswa_kelas_id' => $sk?->id,
                    'guru_id' => $guruId,
                    'tanggal' => $tanggal,
                    'status_hadir' => $status,
                    'keterangan' => $keterangan,
                ]);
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

            // Kirim notifikasi instan ke Wali Murid yang terhubung
            $siswa = Siswa::with('walis')->find($siswaId);
            if ($siswa && $siswa->walis->isNotEmpty()) {
                foreach ($siswa->walis as $wali) {
                    $judul = '';
                    $isi = '';

                    if ($status === 'hadir') {
                        $judul = "Presensi: {$siswa->nama_lengkap} Hadir di Sekolah";
                        $isi = "Alhamdulillah, ananda {$siswa->nama_lengkap} tercatat HADIR pada hari {$tglFormatted}." . ($keterangan ? " Catatan: {$keterangan}" : "");
                    } elseif ($status === 'izin') {
                        $judul = "Presensi: {$siswa->nama_lengkap} Tercatat Izin";
                        $isi = "Catatan kehadiran ananda {$siswa->nama_lengkap} pada hari {$tglFormatted} tercatat IZIN." . ($keterangan ? " Keterangan: {$keterangan}" : "");
                    } elseif ($status === 'alpa') {
                        $judul = "⚠️ Peringatan: {$siswa->nama_lengkap} Tercatat Alpha (Tidak Hadir)";
                        $isi = "Pemberitahuan: Ananda {$siswa->nama_lengkap} tercatat ALPHA (tidak hadir tanpa keterangan) pada hari {$tglFormatted}. Mohon konfirmasi ke pihak sekolah/wali kelas jika berhalangan.";
                    } elseif ($status === 'sakit') {
                        $judul = "Presensi: {$siswa->nama_lengkap} Tercatat Sakit";
                        $isi = "Catatan kehadiran ananda {$siswa->nama_lengkap} pada hari {$tglFormatted} tercatat SAKIT." . ($keterangan ? " Keterangan: {$keterangan}" : "") . " Syafakallah, semoga lekas sehat kembali.";
                    }

                    Notifikasi::create([
                        'user_id' => $currentUser->id ?? 1,
                        'wali_murid_id' => $wali->id,
                        'judul' => $judul,
                        'isi' => $isi,
                        'dibaca_pada' => null,
                    ]);
                }
            }
        }

        $summaryMsg = "Presensi {$tglFormatted} berhasil disimpan! (Hadir: {$countHadir}, Izin: {$countIzin}, Alpha: {$countAlpa}, Sakit: {$countSakit}). Notifikasi otomatis telah dikirim ke orang tua santri.";

        \App\Models\AuditLog::log('update', 'absensis', null, "Input/update batch presensi tanggal {$tglFormatted} (Hadir: {$countHadir}, Izin: {$countIzin}, Alpha: {$countAlpa}, Sakit: {$countSakit})");

        return redirect()->back()->with('success', $summaryMsg);
    }
}

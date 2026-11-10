<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\Kegiatan;
use App\Models\KategoriKegiatan;
use App\Models\Siswa;
use App\Models\PenilaianSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RekapNilaiController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', PenilaianSiswa::class);

        $selectedKelasId = $request->input('kelas_id');
        $selectedTahunAjaranId = $request->input('tahun_ajaran_id');
        $selectedSemester = $request->input('semester', '1');
        $selectedKategoriId = $request->input('kategori_id');
        $searchSiswa = $request->input('q');

        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get();
        $kategoris = KategoriKegiatan::where('status', 'aktif')->orderBy('urutan')->get();

        if (!$selectedTahunAjaranId && $tahunAjarans->isNotEmpty()) {
            $taAktif = TahunAjaran::active() ?? $tahunAjarans->first();
            $selectedTahunAjaranId = $taAktif?->id;
        }

        if (!$selectedKelasId && $kelasList->isNotEmpty()) {
            $selectedKelasId = $kelasList->first()->id;
        }

        $siswas = collect();
        $kegiatans = collect();
        $matrix = []; // [siswa_id][kegiatan_id] => PenilaianSiswa / 'Belum Dinilai'

        if ($selectedKelasId && $selectedTahunAjaranId) {
            $siswaQuery = Siswa::where('kelas_id', $selectedKelasId);
            if ($searchSiswa) {
                $siswaQuery->where('nama_lengkap', 'like', "%{$searchSiswa}%");
            }
            $siswas = $siswaQuery->orderBy('nama_lengkap')->get();

            $kegiatanQuery = Kegiatan::where('kelas_id', $selectedKelasId)
                ->where('tahun_ajaran_id', $selectedTahunAjaranId)
                ->where('semester', $selectedSemester)
                ->where('status', 'aktif');

            if ($selectedKategoriId) {
                $kegiatanQuery->where('kategori_kegiatan_id', $selectedKategoriId);
            }

            $kegiatans = $kegiatanQuery->orderBy('nama_kegiatan')->get();

            // Ambil semua penilaian untuk siswa dan kegiatan ini
            if ($siswas->isNotEmpty() && $kegiatans->isNotEmpty()) {
                $siswaIds = $siswas->pluck('id')->toArray();
                $kegiatanIds = $kegiatans->pluck('id')->toArray();

                $penilaians = PenilaianSiswa::whereIn('siswa_id', $siswaIds)
                    ->whereIn('kegiatan_id', $kegiatanIds)
                    ->orderByDesc('tanggal_penilaian')
                    ->get();

                // Petakan ke matrix: ambil observasi terbaru per siswa & kegiatan
                foreach ($siswas as $siswa) {
                    $matrix[$siswa->id] = [];
                    foreach ($kegiatans as $kegiatan) {
                        $latest = $penilaians->where('siswa_id', $siswa->id)
                            ->where('kegiatan_id', $kegiatan->id)
                            ->first();

                        $matrix[$siswa->id][$kegiatan->id] = $latest ?: 'Belum Dinilai';
                    }
                }
            }
        }

        return view('penilaian.rekap', compact(
            'kelasList',
            'tahunAjarans',
            'kategoris',
            'siswas',
            'kegiatans',
            'matrix',
            'selectedKelasId',
            'selectedTahunAjaranId',
            'selectedSemester',
            'selectedKategoriId',
            'searchSiswa'
        ));
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TahunAjaran;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\SiswaKelas;
use App\Models\Wali;
use App\Models\WaliMurid;
use App\Models\Absensi;
use App\Models\PerkembanganSiswa;
use Illuminate\Support\Facades\DB;

class TahunAjaranAndSiswaKelasSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Tahun Ajaran
        $taLalu = TahunAjaran::firstOrCreate(
            ['nama' => '2025/2026'],
            [
                'status' => 'arsip',
                'tanggal_mulai' => '2025-07-14',
                'tanggal_selesai' => '2026-06-20',
            ]
        );

        $taAktif = TahunAjaran::firstOrCreate(
            ['nama' => '2026/2027'],
            [
                'status' => 'aktif',
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2027-06-25',
            ]
        );

        // 2. Kaitkan kelas ke tahun ajaran aktif jika belum ada
        Kelas::whereNull('tahun_ajaran_id')->update([
            'tahun_ajaran_id' => $taAktif->id,
        ]);

        // 3. Masukkan siswa ke siswa_kelas (riwayat kelas per tahun ajaran)
        $siswas = Siswa::all();
        foreach ($siswas as $siswa) {
            if ($siswa->kelas_id) {
                $sk = SiswaKelas::firstOrCreate(
                    [
                        'siswa_id' => $siswa->id,
                        'kelas_id' => $siswa->kelas_id,
                        'tahun_ajaran_id' => $taAktif->id,
                    ],
                    [
                        'status' => 'aktif',
                    ]
                );

                // Update absensis yang belum memiliki siswa_kelas_id
                $kelas = Kelas::find($siswa->kelas_id);
                Absensi::where('siswa_id', $siswa->id)
                    ->whereNull('siswa_kelas_id')
                    ->update([
                        'siswa_kelas_id' => $sk->id,
                        'guru_id' => $kelas?->wali_kelas_id,
                    ]);

                // Update perkembangan_siswas yang belum memiliki siswa_kelas_id
                PerkembanganSiswa::where('siswa_id', $siswa->id)
                    ->whereNull('siswa_kelas_id')
                    ->update([
                        'siswa_kelas_id' => $sk->id,
                    ]);
            }
        }

        // 4. Sinkronisasi data walis ke wali_murids
        $walis = Wali::all();
        foreach ($walis as $w) {
            WaliMurid::firstOrCreate(
                ['id' => $w->id],
                [
                    'user_id' => $w->user_id,
                    'nama' => $w->nama,
                    'no_hp' => $w->no_hp,
                    'alamat' => $w->alamat,
                    'pekerjaan' => $w->pekerjaan,
                ]
            );
        }
    }
}


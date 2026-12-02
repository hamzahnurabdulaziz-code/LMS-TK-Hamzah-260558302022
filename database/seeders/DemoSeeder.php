<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\LaporanAktivitas;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\PerkembanganSiswa;
use App\Models\RiwayatMengajarGuru;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Wali;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoSeeder extends Seeder
{
    /**
     * Seeder data sintetis khusus untuk lingkungan Demo / Testing terisolasi.
     * DILARANG keras dijalankan pada database produksi maupun operasional sekolah.
     */
    public function run(): void
    {
        $connectionName = DB::getDefaultConnection();
        $databaseName = (string) DB::connection()->getDatabaseName();

        if (
            app()->environment('production')
            || $connectionName === 'mysql_production'
            || in_array($databaseName, ['sistem_informasi_tkit_production', 'sistem_informasi_tkit'], true)
        ) {
            throw new RuntimeException(
                "KEAMANAN PRODUKSI: DemoSeeder dilarang dijalankan pada environment produksi atau database '{$databaseName}'!"
            );
        }

        // 1. Admin Demo
        $admin = User::updateOrCreate(
            ['email' => 'admin@tkit-alkautsar.sch.id'],
            [
                'name' => 'Ustadz Admin Al-Kautsar',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'account_status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Demo Administrator',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'account_status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        // 2. Data Guru Sintetis & Akun Pendidik Demo
        $gurusData = [
            [
                'nama' => 'Ustadzah Hj. Khadijah, M.Pd',
                'email' => 'khadijah@tkit-alkautsar.sch.id',
                'nip' => '198204122008012001',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Bandung',
                'tanggal_lahir' => '1982-04-12',
                'no_telepon' => '081234567801',
                'alamat' => 'Jl. Kautsar Mulia No. 12, Kompleks Al-Kautsar Bekasi',
                'jabatan' => 'Kepala Sekolah',
                'tanggal_mulai_mengajar' => '2008-07-14',
            ],
            [
                'nama' => 'Ustadzah Siti Fatimah, S.Pd.I',
                'email' => 'fatimah@tkit-alkautsar.sch.id',
                'nip' => '198906152014022003',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '1989-06-15',
                'no_telepon' => '081234567802',
                'alamat' => 'Jl. Melati Indah Blok B3 No. 4 Bekasi',
                'jabatan' => 'Wali Kelas TK-A (Ar-Rahman)',
                'tanggal_mulai_mengajar' => '2014-07-14',
            ],
            [
                'nama' => 'Ustadzah Nurul Hidayah, S.Pd',
                'email' => 'nurul@tkit-alkautsar.sch.id',
                'nip' => '199208202018032005',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Bogor',
                'tanggal_lahir' => '1992-08-20',
                'no_telepon' => '081234567803',
                'alamat' => 'Perumahan Griya Asri No. 18 Bekasi',
                'jabatan' => 'Wali Kelas TK-A (Ar-Rahim)',
                'tanggal_mulai_mengajar' => '2018-07-16',
            ],
            [
                'nama' => 'Ustadzah Rahmawati, S.Pd',
                'email' => 'rahmawati@tkit-alkautsar.sch.id',
                'nip' => '199011032015012004',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Depok',
                'tanggal_lahir' => '1990-11-03',
                'no_telepon' => '081234567804',
                'alamat' => 'Jl. Cendrawasih Emas No. 7 Bekasi',
                'jabatan' => 'Wali Kelas TK-B (Al-Fatih)',
                'tanggal_mulai_mengajar' => '2015-07-13',
            ],
            [
                'nama' => 'Ustadzah Maryam Zulaikha, S.Pd.I',
                'email' => 'maryam@tkit-alkautsar.sch.id',
                'nip' => '199403192019022002',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Bekasi',
                'tanggal_lahir' => '1994-03-19',
                'no_telepon' => '081234567805',
                'alamat' => 'Jl. Kenanga Asri No. 25 Tambun Bekasi',
                'jabatan' => 'Wali Kelas TK-B (Al-Ikhlas)',
                'tanggal_mulai_mengajar' => '2019-07-15',
            ],
            [
                'nama' => 'Ustadz Ahmad Fauzi, S.Pd.I',
                'email' => 'fauzi@tkit-alkautsar.sch.id',
                'nip' => '199107102016021001',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Sukabumi',
                'tanggal_lahir' => '1991-07-10',
                'no_telepon' => '081234567806',
                'alamat' => 'Jl. Mawar Raya No. 9 Cikarang Bekasi',
                'jabatan' => 'Koordinator Tahfidz & PAI',
                'tanggal_mulai_mengajar' => '2016-07-18',
            ],
            [
                'nama' => 'Ustadzah Annisa Fitri, S.Psi',
                'email' => 'annisa@tkit-alkautsar.sch.id',
                'nip' => '199512012020012006',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Tangerang',
                'tanggal_lahir' => '1995-12-01',
                'no_telepon' => '081234567807',
                'alamat' => 'Jl. Flamboyan Indah No. 11 Bekasi',
                'jabatan' => 'Konselor Anak & Tumbuh Kembang',
                'tanggal_mulai_mengajar' => '2020-07-13',
            ],
        ];

        $createdGurus = [];
        foreach ($gurusData as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['nama'],
                    'password' => Hash::make('password'),
                    'role' => 'guru',
                    'account_status' => 'active',
                    'email_verified_at' => now(),
                ]
            );

            $guru = Guru::updateOrCreate(
                ['nip' => $data['nip']],
                [
                    'user_id' => $user->id,
                    'nama_lengkap' => $data['nama'],
                    'jenis_kelamin' => $data['jenis_kelamin'],
                    'tempat_lahir' => $data['tempat_lahir'],
                    'tanggal_lahir' => $data['tanggal_lahir'],
                    'email' => $data['email'],
                    'no_telepon' => $data['no_telepon'],
                    'no_hp' => $data['no_telepon'],
                    'alamat' => $data['alamat'],
                    'jabatan' => $data['jabatan'],
                    'tanggal_mulai_mengajar' => $data['tanggal_mulai_mengajar'],
                    'status' => 'aktif',
                    'is_active' => true,
                ]
            );

            $createdGurus[$data['email']] = $guru;
        }

        // 3. Data Kelas (Rombel)
        $kelasData = [
            [
                'nama_kelas' => 'TK-A Ar-Rahman',
                'tingkat' => 'TK-A',
                'tahun_ajaran' => '2026/2027',
                'wali_kelas_id' => $createdGurus['fatimah@tkit-alkautsar.sch.id']->id ?? null,
                'deskripsi' => 'Rombongan belajar santri usia 4-5 tahun fokus pengenalan huruf hijaiyah dan motorik dasar.',
            ],
            [
                'nama_kelas' => 'TK-A Ar-Rahim',
                'tingkat' => 'TK-A',
                'tahun_ajaran' => '2026/2027',
                'wali_kelas_id' => $createdGurus['nurul@tkit-alkautsar.sch.id']->id ?? null,
                'deskripsi' => 'Rombongan belajar santri usia 4-5 tahun fokus pembiasaan adab Islami dan kemandirian.',
            ],
            [
                'nama_kelas' => 'TK-B Al-Fatih',
                'tingkat' => 'TK-B',
                'tahun_ajaran' => '2026/2027',
                'wali_kelas_id' => $createdGurus['rahmawati@tkit-alkautsar.sch.id']->id ?? null,
                'deskripsi' => 'Rombongan belajar santri usia 5-6 tahun persiapan masuk SD, tahfidz Juz 30, dan calistung ramah anak.',
            ],
            [
                'nama_kelas' => 'TK-B Al-Ikhlas',
                'tingkat' => 'TK-B',
                'tahun_ajaran' => '2026/2027',
                'wali_kelas_id' => $createdGurus['maryam@tkit-alkautsar.sch.id']->id ?? null,
                'deskripsi' => 'Rombongan belajar santri usia 5-6 tahun fokus tahfidz surat pendek dan sains kreatif.',
            ],
        ];

        $createdKelas = [];
        foreach ($kelasData as $kData) {
            $kls = Kelas::updateOrCreate(
                ['nama_kelas' => $kData['nama_kelas'], 'tahun_ajaran' => $kData['tahun_ajaran']],
                $kData
            );
            $createdKelas[$kls->nama_kelas] = $kls;
        }

        // 4. Data Siswa Sintetis
        $siswasData = [
            [
                'nis' => 'TKIT-2601',
                'nik' => '3271012304200001',
                'nama_lengkap' => 'Muhammad Hafizh Al-Ghifari',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Bekasi',
                'tanggal_lahir' => '2020-04-14',
                'agama' => 'Islam',
                'alamat' => 'Perumahan Grand Cikarang No. 45 Bekasi',
                'nama_ayah' => 'Rahmat Hidayat, S.T',
                'nama_ibu' => 'Dewi Anggraeni, S.E',
                'no_telepon_orang_tua' => '081398765401',
                'kelas' => 'TK-B Al-Fatih',
                'kelas_id' => $createdKelas['TK-B Al-Fatih']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2025-07-15',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2602',
                'nik' => '3271015608200002',
                'nama_lengkap' => 'Aisyah Humaira Putri',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Bekasi',
                'tanggal_lahir' => '2020-08-22',
                'agama' => 'Islam',
                'alamat' => 'Komp. Permata Buana Blok D No. 8 Bekasi Timur',
                'nama_ayah' => 'dr. Hendra Pratama',
                'nama_ibu' => 'drg. Maya Safitri',
                'no_telepon_orang_tua' => '081398765402',
                'kelas' => 'TK-B Al-Fatih',
                'kelas_id' => $createdKelas['TK-B Al-Fatih']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2025-07-15',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2603',
                'nik' => '3271011211200003',
                'nama_lengkap' => 'Ibrahim Al-Farabi',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '2020-11-05',
                'agama' => 'Islam',
                'alamat' => 'Jl. Anggrek Cendana No. 14 Tambun Selatan',
                'nama_ayah' => 'Farhan Iskandar, M.Sc',
                'nama_ibu' => 'dr. Nabila Zulfa',
                'no_telepon_orang_tua' => '081398765403',
                'kelas' => 'TK-B Al-Ikhlas',
                'kelas_id' => $createdKelas['TK-B Al-Ikhlas']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2025-07-15',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2604',
                'nik' => '3271014502210004',
                'nama_lengkap' => 'Maryam Nur Salsabila',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Bogor',
                'tanggal_lahir' => '2021-02-18',
                'agama' => 'Islam',
                'alamat' => 'Perumahan Graha Indah No. 22 Cikarang Pusat',
                'nama_ayah' => 'Ir. Lukman Hakim',
                'nama_ibu' => 'Siti Aminah, S.Pd',
                'no_telepon_orang_tua' => '081398765404',
                'kelas' => 'TK-A Ar-Rahman',
                'kelas_id' => $createdKelas['TK-A Ar-Rahman']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2026-07-10',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2605',
                'nik' => '3271012906210005',
                'nama_lengkap' => 'Yusuf Maulana Malik',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Bekasi',
                'tanggal_lahir' => '2021-06-30',
                'agama' => 'Islam',
                'alamat' => 'Jl. Kartini Baru No. 102 Bekasi',
                'nama_ayah' => 'Malik Abdul Aziz',
                'nama_ibu' => 'Zahra Amelia',
                'no_telepon_orang_tua' => '081398765405',
                'kelas' => 'TK-A Ar-Rahman',
                'kelas_id' => $createdKelas['TK-A Ar-Rahman']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2026-07-10',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2606',
                'nik' => '3271016709210006',
                'nama_lengkap' => 'Fatimah Azzahra Kirana',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Bekasi',
                'tanggal_lahir' => '2021-09-12',
                'agama' => 'Islam',
                'alamat' => 'Jl. Nusantara Raya Blok A5 Cibitung',
                'nama_ayah' => 'Dimas Surya Wicaksana',
                'nama_ibu' => 'Indah Permatasari',
                'no_telepon_orang_tua' => '081398765406',
                'kelas' => 'TK-A Ar-Rahim',
                'kelas_id' => $createdKelas['TK-A Ar-Rahim']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2026-07-10',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2607',
                'nik' => '3271010301210007',
                'nama_lengkap' => 'Bilal Ahmad Ramadhan',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Bekasi',
                'tanggal_lahir' => '2021-01-08',
                'agama' => 'Islam',
                'alamat' => 'Jl. KH. Noer Ali No. 340 Kalimalang',
                'nama_ayah' => 'Ahmad Syarifuddin',
                'nama_ibu' => 'Nur Azizah',
                'no_telepon_orang_tua' => '081398765407',
                'kelas' => 'TK-A Ar-Rahim',
                'kelas_id' => $createdKelas['TK-A Ar-Rahim']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2026-07-10',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2608',
                'nik' => '3271015505200008',
                'nama_lengkap' => 'Khadijah Shakila Az-Zahra',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Bekasi',
                'tanggal_lahir' => '2020-05-19',
                'agama' => 'Islam',
                'alamat' => 'Jl. Cempaka Mulia No. 17 Cikarang',
                'nama_ayah' => 'Drs. Budi Santoso',
                'nama_ibu' => 'Rina Marlina, S.Sos',
                'no_telepon_orang_tua' => '081398765408',
                'kelas' => 'TK-B Al-Ikhlas',
                'kelas_id' => $createdKelas['TK-B Al-Ikhlas']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2025-07-15',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2609',
                'nik' => '3271011810200009',
                'nama_lengkap' => 'Salman Al-Farisi Rasyid',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '2020-10-25',
                'agama' => 'Islam',
                'alamat' => 'Jl. Ir. H. Juanda No. 88 Bekasi Kota',
                'nama_ayah' => 'Rasyid Ridha, S.Kom',
                'nama_ibu' => 'Anisa Rahmani, M.M',
                'no_telepon_orang_tua' => '081398765409',
                'kelas' => 'TK-B Al-Fatih',
                'kelas_id' => $createdKelas['TK-B Al-Fatih']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2025-07-15',
                'status' => 'aktif',
            ],
            [
                'nis' => 'TKIT-2610',
                'nik' => '3271014107210010',
                'nama_lengkap' => 'Zahira Naura Husna',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Bekasi',
                'tanggal_lahir' => '2021-07-14',
                'agama' => 'Islam',
                'alamat' => 'Jl. Ahmad Yani No. 50 Bekasi Barat',
                'nama_ayah' => 'Faisal Basri',
                'nama_ibu' => 'Halimah Tussa\'diyah',
                'no_telepon_orang_tua' => '081398765410',
                'kelas' => 'TK-A Ar-Rahman',
                'kelas_id' => $createdKelas['TK-A Ar-Rahman']->id ?? null,
                'tahun_ajaran' => '2026/2027',
                'tanggal_masuk' => '2026-07-10',
                'status' => 'aktif',
            ],
        ];

        $createdSiswas = [];
        foreach ($siswasData as $data) {
            $siswa = Siswa::updateOrCreate(['nis' => $data['nis']], $data);
            $createdSiswas[$siswa->nis] = $siswa;
        }

        // 5. Akun & Data Wali Murid Demo
        $userWali1 = User::updateOrCreate(
            ['email' => 'wali@tkit-alkautsar.sch.id'],
            [
                'name' => 'Bapak Rahmat Hidayat, S.T',
                'password' => Hash::make('password'),
                'role' => 'wali_murid',
                'account_status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        $wali1 = Wali::updateOrCreate(
            ['user_id' => $userWali1->id],
            [
                'nama' => 'Rahmat Hidayat, S.T',
                'no_hp' => '081398765401',
                'alamat' => 'Perumahan Grand Cikarang No. 45 Bekasi',
                'pekerjaan' => 'Software Engineer',
            ]
        );

        if (isset($createdSiswas['TKIT-2601'])) {
            $wali1->siswas()->syncWithoutDetaching([
                $createdSiswas['TKIT-2601']->id => ['hubungan' => 'Ayah'],
            ]);
        }

        $userWali2 = User::updateOrCreate(
            ['email' => 'wali.aisyah@tkit-alkautsar.sch.id'],
            [
                'name' => 'dr. Hendra Pratama',
                'password' => Hash::make('password'),
                'role' => 'wali_murid',
                'account_status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        $wali2 = Wali::updateOrCreate(
            ['user_id' => $userWali2->id],
            [
                'nama' => 'dr. Hendra Pratama',
                'no_hp' => '081398765402',
                'alamat' => 'Komp. Permata Buana Blok D No. 8 Bekasi Timur',
                'pekerjaan' => 'Dokter Spesialis Anak',
            ]
        );

        if (isset($createdSiswas['TKIT-2602'])) {
            $wali2->siswas()->syncWithoutDetaching([
                $createdSiswas['TKIT-2602']->id => ['hubungan' => 'Ayah'],
            ]);
        }

        // 6. Data Perkembangan Siswa Demo
        $perkembanganData = [
            [
                'siswa_nis' => 'TKIT-2601',
                'guru_email' => 'rahmawati@tkit-alkautsar.sch.id',
                'tanggal' => Carbon::now()->subDays(2)->toDateString(),
                'aspek' => 'Nilai Agama & Moral',
                'catatan' => 'Alhamdulillah, Ananda Hafizh sangat antusias dan tartil dalam melafalkan Surat Al-Ikhlas, Al-Falaq, dan An-Nas.',
                'rekomendasi' => 'Mohon ayah dan bunda terus mendampingi muraja\'ah surat-surat pendek pilihan di rumah.',
            ],
            [
                'siswa_nis' => 'TKIT-2602',
                'guru_email' => 'rahmawati@tkit-alkautsar.sch.id',
                'tanggal' => Carbon::now()->subDays(3)->toDateString(),
                'aspek' => 'Bahasa & Literasi',
                'catatan' => 'Ananda Aisyah sangat komunikatif dan percaya diri saat menceritakan kisah teladan nabi.',
                'rekomendasi' => 'Perbanyak kegiatan membaca buku cerita Islami interaktif bersama orang tua.',
            ],
        ];

        foreach ($perkembanganData as $p) {
            $siswa = $createdSiswas[$p['siswa_nis']] ?? null;
            $guru = $createdGurus[$p['guru_email']] ?? null;
            if ($siswa && $guru) {
                PerkembanganSiswa::firstOrCreate(
                    [
                        'siswa_id' => $siswa->id,
                        'guru_id' => $guru->id,
                        'tanggal' => $p['tanggal'],
                        'aspek_perkembangan' => $p['aspek'],
                    ],
                    [
                        'catatan' => $p['catatan'],
                        'rekomendasi' => $p['rekomendasi'],
                    ]
                );
            }
        }

        // 7. Data Absensi Demo (7 hari terakhir)
        for ($i = 6; $i >= 0; $i--) {
            $tgl = Carbon::now()->subDays($i);
            if ($tgl->isSunday()) {
                continue;
            }

            foreach ($createdSiswas as $idx => $s) {
                $status = 'hadir';
                $ket = 'Hadir mengikuti kegiatan pembelajaran dan sholat dhuha berjamaah.';
                if ($idx === 'TKIT-2607' && $i === 2) {
                    $status = 'izin';
                    $ket = 'Izin keperluan keluarga.';
                } elseif ($idx === 'TKIT-2603' && $i === 1) {
                    $status = 'sakit';
                    $ket = 'Sakit demam, istirahat di rumah.';
                }

                Absensi::updateOrCreate(
                    ['siswa_id' => $s->id, 'tanggal' => $tgl->toDateString()],
                    ['status_hadir' => $status, 'keterangan' => $ket]
                );
            }
        }

        // 8. Pengumuman Sekolah Demo
        $pengumumanList = [
            [
                'judul' => 'Sosialisasi Kurikulum Karakter Islami & Pertemuan Wali Murid',
                'isi' => 'Mengundang segenap ayah dan bunda wali murid TKIT Al-Kautsar untuk menghadiri Sosialisasi Kurikulum Semester Ganjil T.A. 2026/2027.',
                'tanggal_publish' => Carbon::now()->subDays(1)->toDateString(),
                'kategori' => 'Parenting',
                'is_active' => true,
            ],
            [
                'judul' => 'Kegiatan Outing Class & Tadabbur Alam Kebun Raya',
                'isi' => 'Santri TK-A dan TK-B akan melaksanakan kegiatan Tadabbur Alam pada pekan depan.',
                'tanggal_publish' => Carbon::now()->subDays(3)->toDateString(),
                'kategori' => 'Kegiatan',
                'is_active' => true,
            ],
        ];

        foreach ($pengumumanList as $item) {
            Pengumuman::firstOrCreate(
                ['judul' => $item['judul']],
                array_merge($item, ['user_id' => $admin->id])
            );
        }

        // 9. Notifikasi Demo
        Notifikasi::firstOrCreate(
            ['wali_murid_id' => $wali1->id, 'judul' => 'Catatan Observasi Perkembangan Ananda Hafizh Diperbarui'],
            [
                'user_id' => $admin->id,
                'isi' => 'Ustadzah Rahmawati telah menambahkan catatan perkembangan untuk ananda Muhammad Hafizh Al-Ghifari.',
                'dibaca_pada' => null,
            ]
        );

        // 10. Jadwal Demo
        Jadwal::firstOrCreate(
            ['kegiatan' => 'Tadabbur Alam & Outing Class'],
            [
                'tanggal' => Carbon::now()->addDays(5)->toDateString(),
                'waktu' => '08:00 - 12:00 WIB',
                'lokasi' => 'Taman Wisata & Kebun Edukasi Bekasi',
                'keterangan' => 'Mengenal flora, fauna, dan adab menyayangi makhluk ciptaan Allah.',
                'sasaran' => 'Semua Siswa',
            ]
        );

        // 11. Laporan Aktivitas Demo
        LaporanAktivitas::firstOrCreate(
            ['jenis_laporan' => 'Laporan Rekapitulasi Dewan Guru', 'file_laporan' => 'Rekapitulasi_Dewan_Guru_TKIT_2026.pdf'],
            [
                'user_id' => $admin->id,
                'dicetak_pada' => Carbon::now()->subDays(2),
            ]
        );

        $this->call(TahunAjaranAndSiswaKelasSeeder::class);
        $this->call(KategoriDanKegiatanSeeder::class);

        // 12. Sinkronisasi Riwayat Mengajar Guru
        foreach (Kelas::whereNotNull('wali_kelas_id')->get() as $kls) {
            RiwayatMengajarGuru::firstOrCreate(
                [
                    'guru_id' => $kls->wali_kelas_id,
                    'kelas_id' => $kls->id,
                    'tahun_ajaran_id' => $kls->tahun_ajaran_id,
                ],
                [
                    'nama_kelas' => $kls->nama_kelas,
                    'tahun_ajaran' => $kls->tahunAjaran?->nama ?? ($kls->tahun_ajaran ?? '2026/2027'),
                    'jabatan' => 'Wali Kelas',
                    'tanggal_mulai' => now()->toDateString(),
                    'status' => ($kls->status ?? 'aktif') === 'aktif' ? 'aktif' : 'selesai',
                    'catatan' => 'Penugasan demo awal wali kelas',
                ]
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Wali;
use App\Models\PerkembanganSiswa;
use App\Models\Absensi;
use App\Models\Pengumuman;
use App\Models\Notifikasi;
use App\Models\Jadwal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with complete realistic TKIT Al-Kautsar data.
     */
    public function run(): void
    {
        // 1. Admin Utama
        $admin = User::updateOrCreate(
            ['email' => 'admin@tkit-alkautsar.sch.id'],
            [
                'name' => 'Ustadz Admin Al-Kautsar',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // Backup test admin
        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Demo Administrator',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // 2. Data Guru & Akun Pendidik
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
                    'alamat' => $data['alamat'],
                    'jabatan' => $data['jabatan'],
                    'is_active' => true,
                ]
            );

            $createdGurus[$data['email']] = $guru;
        }

        // 3. Data Kelas (Rombel)
        $kelasData = [
            [
                'nama_kelas' => 'TK-A Ar-Rahman',
                'tahun_ajaran' => '2026/2027',
                'wali_kelas_id' => $createdGurus['fatimah@tkit-alkautsar.sch.id']->id ?? null,
                'deskripsi' => 'Rombongan belajar santri usia 4-5 tahun fokus pengenalan huruf hijaiyah dan motorik dasar.',
            ],
            [
                'nama_kelas' => 'TK-A Ar-Rahim',
                'tahun_ajaran' => '2026/2027',
                'wali_kelas_id' => $createdGurus['nurul@tkit-alkautsar.sch.id']->id ?? null,
                'deskripsi' => 'Rombongan belajar santri usia 4-5 tahun fokus pembiasaan adab Islami dan kemandirian.',
            ],
            [
                'nama_kelas' => 'TK-B Al-Fatih',
                'tahun_ajaran' => '2026/2027',
                'wali_kelas_id' => $createdGurus['rahmawati@tkit-alkautsar.sch.id']->id ?? null,
                'deskripsi' => 'Rombongan belajar santri usia 5-6 tahun persiapan masuk SD, tahfidz Juz 30, dan calistung ramah anak.',
            ],
            [
                'nama_kelas' => 'TK-B Al-Ikhlas',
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

        // 4. Data Siswa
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
            $siswa = Siswa::updateOrCreate(
                ['nis' => $data['nis']],
                $data
            );
            $createdSiswas[$siswa->nis] = $siswa;
        }

        // 5. Akun & Data Wali Murid
        // Akun Wali Murid Utama: Rahmat Hidayat (Wali Muhammad Hafizh)
        $userWali1 = User::updateOrCreate(
            ['email' => 'wali@tkit-alkautsar.sch.id'],
            [
                'name' => 'Bapak Rahmat Hidayat, S.T',
                'password' => Hash::make('password'),
                'role' => 'wali_murid',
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

        // Connect Wali 1 to Muhammad Hafizh Al-Ghifari
        if (isset($createdSiswas['TKIT-2601'])) {
            $wali1->siswas()->syncWithoutDetaching([
                $createdSiswas['TKIT-2601']->id => ['hubungan' => 'Ayah']
            ]);
        }

        // Akun Wali Murid Kedua: dr. Hendra Pratama (Wali Aisyah)
        $userWali2 = User::updateOrCreate(
            ['email' => 'wali.aisyah@tkit-alkautsar.sch.id'],
            [
                'name' => 'dr. Hendra Pratama',
                'password' => Hash::make('password'),
                'role' => 'wali_murid',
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
                $createdSiswas['TKIT-2602']->id => ['hubungan' => 'Ayah']
            ]);
        }

        // 6. Data Perkembangan Siswa (Observasi Guru)
        $perkembanganData = [
            [
                'siswa_nis' => 'TKIT-2601',
                'guru_email' => 'rahmawati@tkit-alkautsar.sch.id',
                'tanggal' => Carbon::now()->subDays(2)->toDateString(),
                'aspek' => 'Nilai Agama & Moral',
                'catatan' => 'Alhamdulillah, Ananda Hafizh sangat antusias dan tartil dalam melafalkan Surat Al-Ikhlas, Al-Falaq, dan An-Nas. Adab berdoa sebelum dan sesudah kegiatan makan maupun belajar dilakukan dengan tertib dan khusyuk.',
                'rekomendasi' => 'Mohon ayah dan bunda terus mendampingi muraja\'ah surat-surat pendek pilihan di rumah saat menjelang istirahat malam.',
            ],
            [
                'siswa_nis' => 'TKIT-2601',
                'guru_email' => 'rahmawati@tkit-alkautsar.sch.id',
                'tanggal' => Carbon::now()->subDays(5)->toDateString(),
                'aspek' => 'Fisik & Motorik',
                'catatan' => 'Motorik halus ananda berkembang sangat baik, sudah mampu menggunting garis lengkung dengan presisi serta memegang pensil dengan posisi tripod grip yang tepat. Keseimbangan tubuh saat berjalan di titian bambu sangat lincah.',
                'rekomendasi' => 'Dapat diberikan aktivitas meronce manik-manik atau melipat origami sederhana di rumah untuk ketangkasan jari.',
            ],
            [
                'siswa_nis' => 'TKIT-2601',
                'guru_email' => 'rahmawati@tkit-alkautsar.sch.id',
                'tanggal' => Carbon::now()->subDays(10)->toDateString(),
                'aspek' => 'Sosial Emosional & Kemandirian',
                'catatan' => 'Ananda memiliki empati tinggi, suka menolong teman yang kesulitan merapikan mainan di sentra balok, serta sabar saat mengantre giliran mencuci tangan dengan sabun.',
                'rekomendasi' => 'Berikan apresiasi dan pujian verbal di rumah ketika ananda berinisiatif membantu pekerjaan ringan bunda.',
            ],
            [
                'siswa_nis' => 'TKIT-2602',
                'guru_email' => 'rahmawati@tkit-alkautsar.sch.id',
                'tanggal' => Carbon::now()->subDays(3)->toDateString(),
                'aspek' => 'Bahasa & Literasi',
                'catatan' => 'Ananda Aisyah sangat komunikatif dan percaya diri. Mampu menceritakan kembali kisah Teladan Nabi Musa AS dengan bahasa yang santun, runtut, dan kaya kosa kata.',
                'rekomendasi' => 'Perbanyak kegiatan membaca buku cerita Islami interaktif bersama orang tua untuk memperkaya wawasan.',
            ],
            [
                'siswa_nis' => 'TKIT-2604',
                'guru_email' => 'fatimah@tkit-alkautsar.sch.id',
                'tanggal' => Carbon::now()->subDays(4)->toDateString(),
                'aspek' => 'Kognitif & Logika',
                'catatan' => 'Ananda Maryam cepat memahami konsep penjumlahan benda sederhana 1-10 menggunakan media kancing warna. Mengenal pola bentuk geometri lingkaran, segitiga, dan bujur sangkar dengan tepat.',
                'rekomendasi' => 'Ajak ananda menghitung buah atau peralatan makan saat mempersiapkan sarapan pagi.',
            ],
            [
                'siswa_nis' => 'TKIT-2605',
                'guru_email' => 'fatimah@tkit-alkautsar.sch.id',
                'tanggal' => Carbon::now()->subDays(6)->toDateString(),
                'aspek' => 'Seni & Kreativitas',
                'catatan' => 'Ananda Yusuf sangat kreatif dalam memadukan warna pada lukisan kaligrafi lafadz Allah. Mampu menyanyikan nasyid rukun Islam dengan nada yang riang.',
                'rekomendasi' => 'Sediakan media kanvas mini atau cat air non-toksik agar ananda leluasa bereksplorasi warna.',
            ],
        ];

        foreach ($perkembanganData as $p) {
            $siswa = $createdSiswas[$p['siswa_nis']] ?? null;
            $guru = $createdGurus[$p['guru_email']] ?? null;
            if ($siswa && $guru) {
                PerkembanganSiswa::create([
                    'siswa_id' => $siswa->id,
                    'guru_id' => $guru->id,
                    'tanggal' => $p['tanggal'],
                    'aspek_perkembangan' => $p['aspek'],
                    'catatan' => $p['catatan'],
                    'rekomendasi' => $p['rekomendasi'],
                ]);
            }
        }

        // 7. Data Absensi Siswa
        // Buat absensi untuk 7 hari terakhir
        for ($i = 6; $i >= 0; $i--) {
            $tgl = Carbon::now()->subDays($i);
            // Lewati hari Minggu
            if ($tgl->isSunday()) continue;

            foreach ($createdSiswas as $idx => $s) {
                // Tentukan status acak realistis (mayoritas hadir)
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
                    [
                        'siswa_id' => $s->id,
                        'tanggal' => $tgl->toDateString(),
                    ],
                    [
                        'status_hadir' => $status,
                        'keterangan' => $ket,
                    ]
                );
            }
        }

        // 8. Data Pengumuman Sekolah
        $pengumumanList = [
            [
                'judul' => 'Sosialisasi Kurikulum Karakter Islami & Pertemuan Wali Murid',
                'isi' => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nKami mengundang segenap ayah dan bunda wali murid TKIT Al-Kautsar untuk menghadiri agenda Sosialisasi Kurikulum & Parenting Islami Semester Ganjil T.A. 2026/2027. Acara akan dilaksanakan pada hari Sabtu, bertempat di Aula Utama TKIT Al-Kautsar Kabupaten Bekasi.\n\nKehadiran ayah bunda sangat penting untuk menyelaraskan pembiasaan adab di rumah dan sekolah.",
                'tanggal_publish' => Carbon::now()->subDays(1)->toDateString(),
                'kategori' => 'Parenting',
                'is_active' => true,
            ],
            [
                'judul' => 'Kegiatan Outing Class & Tadabbur Alam Kebun Raya',
                'isi' => "Bismillah. Dalam rangka mengenalkan kebesaran ciptaan Allah SWT secara nyata, seluruh santri TK-A dan TK-B akan melaksanakan kegiatan Tadabbur Alam pada pekan depan.\n\nMohon ananda mengenakan seragam olahraga, membawa botol minum, topi, dan obat pribadi bila diperlukan.",
                'tanggal_publish' => Carbon::now()->subDays(3)->toDateString(),
                'kategori' => 'Kegiatan',
                'is_active' => true,
            ],
            [
                'judul' => 'Pemeriksaan Kesehatan Gigi & Tumbuh Kembang Bersama Puskesmas',
                'isi' => "InsyaAllah pada hari Kamis mendatang akan dilaksanakan program skrining kesehatan gigi, telinga, serta penimbangan berat dan tinggi badan oleh tim dokter anak. Diharapkan santri hadir tepat waktu pukul 07.30 WIB.",
                'tanggal_publish' => Carbon::now()->subDays(7)->toDateString(),
                'kategori' => 'Akademik',
                'is_active' => true,
            ],
        ];

        foreach ($pengumumanList as $item) {
            Pengumuman::create(array_merge($item, [
                'user_id' => $admin->id,
            ]));
        }

        // 9. Data Notifikasi untuk Wali Murid
        Notifikasi::create([
            'user_id' => $admin->id,
            'wali_murid_id' => $wali1->id,
            'judul' => 'Catatan Observasi Perkembangan Ananda Hafizh Diperbarui',
            'isi' => 'Ustadzah Rahmawati telah menambahkan catatan perkembangan aspek Nilai Agama & Moral serta Motorik untuk ananda Muhammad Hafizh Al-Ghifari.',
            'dibaca_pada' => null,
        ]);

        Notifikasi::create([
            'user_id' => $admin->id,
            'wali_murid_id' => $wali1->id,
            'judul' => 'Pengingat: Seragam Khusus Tadabbur Alam',
            'isi' => 'Mohon ananda disiapkan seragam olahraga warna hijau dan sepatu olahraga untuk outing class esok hari.',
            'dibaca_pada' => Carbon::now()->subHours(5),
        ]);

        Notifikasi::create([
            'user_id' => $admin->id,
            'wali_murid_id' => $wali2->id,
            'judul' => 'Apresiasi Tahfidz Surat Pendek Ananda Aisyah',
            'isi' => 'Maa syaa Allah, ananda Aisyah berhasil menuntaskan setoran hafalan Surat An-Nasr dengan makhraj yang baik hari ini.',
            'dibaca_pada' => null,
        ]);

        // 10. Jadwal Kegiatan / Agenda Sekolah
        $jadwalList = [
            [
                'kegiatan' => 'Tadabbur Alam & Outing Class',
                'tanggal' => Carbon::now()->addDays(5)->toDateString(),
                'waktu' => '08:00 - 12:00 WIB',
                'lokasi' => 'Taman Wisata & Kebun Edukasi Bekasi',
                'keterangan' => 'Mengenal flora, fauna, dan adab menyayangi makhluk ciptaan Allah.',
                'sasaran' => 'Semua Siswa',
            ],
            [
                'kegiatan' => 'Praktik Manasik Haji Cilik',
                'tanggal' => Carbon::now()->addDays(12)->toDateString(),
                'waktu' => '07:30 - 11:30 WIB',
                'lokasi' => 'Pusat Manasik Haji Al-Barkah Bekasi',
                'keterangan' => 'Santri mengenakan kain ihram putih didampingi wali santri.',
                'sasaran' => 'Semua Siswa',
            ],
            [
                'kegiatan' => 'Parenting & Seminar Tumbuh Kembang',
                'tanggal' => Carbon::now()->addDays(19)->toDateString(),
                'waktu' => '09:00 - 11:30 WIB',
                'lokasi' => 'Aula Utama TKIT Al-Kautsar',
                'keterangan' => 'Tema: Menumbuhkan Cinta Al-Qur\'an Sejak Usia Dini.',
                'sasaran' => 'Wali Murid',
            ],
            [
                'kegiatan' => 'Pemeriksaan Kesehatan & Skrining Gigi',
                'tanggal' => Carbon::now()->addDays(26)->toDateString(),
                'waktu' => '08:30 - 11:00 WIB',
                'lokasi' => 'UKS TKIT Al-Kautsar',
                'keterangan' => 'Pemeriksaan rutin semesteran bersama dokter puskesmas setempat.',
                'sasaran' => 'Semua Siswa',
            ],
        ];

        foreach ($jadwalList as $j) {
            Jadwal::create($j);
        }

        // 11. Data Laporan Aktivitas Administrasi (Sesuai dbdiagram.io)
        $laporanSeed = [
            [
                'user_id' => $admin->id,
                'jenis_laporan' => 'Laporan Rekapitulasi Dewan Guru',
                'file_laporan' => 'Rekapitulasi_Dewan_Guru_TKIT_2026.pdf',
                'dicetak_pada' => Carbon::now()->subDays(2),
            ],
            [
                'user_id' => $admin->id,
                'jenis_laporan' => 'Laporan Data Peserta Didik TK-A & TK-B',
                'file_laporan' => 'Data_Santri_TKIT_AlKautsar_2026.pdf',
                'dicetak_pada' => Carbon::now()->subDays(3),
            ],
            [
                'user_id' => $admin->id,
                'jenis_laporan' => 'Laporan Observasi Perkembangan Santri',
                'file_laporan' => 'Rapor_Observasi_Perkembangan_Semester1.pdf',
                'dicetak_pada' => Carbon::now()->subDays(4),
            ],
            [
                'user_id' => $admin->id,
                'jenis_laporan' => 'Laporan Rekapitulasi Presensi Santri',
                'periode_mulai' => Carbon::now()->startOfMonth()->toDateString(),
                'periode_selesai' => Carbon::now()->endOfMonth()->toDateString(),
                'file_laporan' => 'Rekap_Presensi_Bulan_Ini.pdf',
                'dicetak_pada' => Carbon::now()->subHours(8),
            ],
        ];

        foreach ($laporanSeed as $ls) {
            \App\Models\LaporanAktivitas::create($ls);
        }

        // 12. Tahun Ajaran, Siswa Kelas, & Wali Murid Synchronization
        $this->call(TahunAjaranAndSiswaKelasSeeder::class);

        // 13. Kategori Standar & Kegiatan TKIT
        $this->call(KategoriDanKegiatanSeeder::class);
    }
}

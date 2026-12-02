<?php

namespace Database\Seeders;

use App\Models\KategoriKegiatan;
use App\Models\SchoolSetting;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $kategoris = [
            [
                'nama_kategori' => 'Nilai Agama dan Budi Pekerti',
                'deskripsi' => 'Pengembangan akhlak mulia, hafalan doa, surat pendek, praktik ibadah, dan pengenalan huruf hijaiyah.',
                'urutan' => 1,
            ],
            [
                'nama_kategori' => 'Jati Diri dan Kemandirian',
                'deskripsi' => 'Kemandirian personal, adab makan, kebersihan diri, pengelolaan emosi, dan kerja sama sosial.',
                'urutan' => 2,
            ],
            [
                'nama_kategori' => 'Literasi Awal',
                'deskripsi' => 'Pengenalan alfabet/kata sederhana, menyimak dongeng/cerita, menceritakan kembali, dan komunikasi verbal.',
                'urutan' => 3,
            ],
            [
                'nama_kategori' => 'Numerasi Awal',
                'deskripsi' => 'Pengenalan angka, berhitung benda nyata, pola bentuk geometri, dan logika pemecahan masalah sederhana.',
                'urutan' => 4,
            ],
            [
                'nama_kategori' => 'Motorik dan Olahraga',
                'deskripsi' => 'Koordinasi motorik kasar (senam, melompat, keseimbangan) dan motorik halus (menggunting, meronce, mewarnai).',
                'urutan' => 5,
            ],
            [
                'nama_kategori' => 'Seni dan Kreativitas',
                'deskripsi' => 'Ekspresi kreasi visual, melukis, bernyanyi nasyid/lagu anak islami, dan bermain peran tematik.',
                'urutan' => 6,
            ],
            [
                'nama_kategori' => 'Sains dan Eksplorasi',
                'deskripsi' => 'Eksplorasi fenomena alam ciptaan Allah, mengamati tanaman, hewan, dan eksperimen ilmiah sederhana.',
                'urutan' => 7,
            ],
            [
                'nama_kategori' => 'Kegiatan Khusus Sekolah',
                'deskripsi' => 'Manasik haji cilik, market day islami, santunan sosial yatim/dhuafa, dan outbound edukatif.',
                'urutan' => 8,
            ],
        ];

        foreach ($kategoris as $item) {
            KategoriKegiatan::firstOrCreate(
                ['nama_kategori' => $item['nama_kategori']],
                [
                    'deskripsi' => $item['deskripsi'],
                    'urutan' => $item['urutan'],
                    'status' => 'aktif',
                ]
            );
        }

        if (TahunAjaran::count() === 0) {
            $year = (int) date('Y');
            TahunAjaran::create([
                'nama' => $year . '/' . ($year + 1),
                'status' => 'aktif',
                'tanggal_mulai' => $year . '-07-01',
                'tanggal_selesai' => ($year + 1) . '-06-30',
            ]);
        }

        $defaults = [
            ['key' => 'school_name', 'value' => 'TKIT Al-Kautsar', 'group' => 'identity'],
            ['key' => 'school_foundation', 'value' => 'Yayasan Pendidikan Islam Al-Kautsar', 'group' => 'identity'],
            ['key' => 'school_address', 'value' => 'Kabupaten Bekasi, Jawa Barat', 'group' => 'identity'],
            ['key' => 'school_email', 'value' => 'info@tkit-alkautsar.sch.id', 'group' => 'identity'],
            ['key' => 'initial_setup_completed', 'value' => '0', 'group' => 'setup'],
        ];

        foreach ($defaults as $setting) {
            SchoolSetting::firstOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'group' => $setting['group']]
            );
        }
    }
}

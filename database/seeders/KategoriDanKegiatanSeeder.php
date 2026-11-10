<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KategoriKegiatan;
use App\Models\Kegiatan;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;

class KategoriDanKegiatanSeeder extends Seeder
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

        foreach ($kategoris as $k) {
            KategoriKegiatan::firstOrCreate(
                ['nama_kategori' => $k['nama_kategori']],
                [
                    'deskripsi' => $k['deskripsi'],
                    'urutan' => $k['urutan'],
                    'status' => 'aktif',
                ]
            );
        }

        // Contoh kegiatan awal untuk guru dan kelas aktif
        $ta = TahunAjaran::active() ?? TahunAjaran::latest()->first();
        $gurus = Guru::where('is_active', true)->get();
        $kelasList = Kelas::all();

        if ($gurus->isNotEmpty() && $kelasList->isNotEmpty() && $ta) {
            $katAgama = KategoriKegiatan::where('nama_kategori', 'Nilai Agama dan Budi Pekerti')->first();
            $katMotorik = KategoriKegiatan::where('nama_kategori', 'Motorik dan Olahraga')->first();
            $katLiterasi = KategoriKegiatan::where('nama_kategori', 'Literasi Awal')->first();

            foreach ($kelasList as $kelas) {
                $guru = $kelas->waliKelas ?: $gurus->first();

                if ($katAgama) {
                    Kegiatan::firstOrCreate(
                        [
                            'nama_kegiatan' => 'Mengenal Huruf Hijaiyah dan Makhraj Dasar',
                            'kelas_id' => $kelas->id,
                            'tahun_ajaran_id' => $ta->id,
                            'semester' => '1',
                        ],
                        [
                            'kategori_kegiatan_id' => $katAgama->id,
                            'guru_id' => $guru->id,
                            'deskripsi' => 'Mengenalkan huruf hijaiyah alif sampai ya dengan pengucapan yang tartil dan makhraj yang benar.',
                            'indikator_penilaian' => 'Mampu melafalkan huruf hijaiyah acak dengan benar dan menunjukkan simbol hurufnya.',
                            'status' => 'aktif',
                        ]
                    );

                    Kegiatan::firstOrCreate(
                        [
                            'nama_kegiatan' => 'Praktik Doa Harian dan Gerakan Wudhu',
                            'kelas_id' => $kelas->id,
                            'tahun_ajaran_id' => $ta->id,
                            'semester' => '1',
                        ],
                        [
                            'kategori_kegiatan_id' => $katAgama->id,
                            'guru_id' => $guru->id,
                            'deskripsi' => 'Pembiasaan doa sebelum dan sesudah makan serta urutan rukun wudhu yang tertib.',
                            'indikator_penilaian' => 'Menghafal doa harian dengan fasih dan mempraktikkan wudhu mandiri.',
                            'status' => 'aktif',
                        ]
                    );
                }

                if ($katMotorik) {
                    Kegiatan::firstOrCreate(
                        [
                            'nama_kegiatan' => 'Motorik Halus: Menggunting Pola & Mewarnai Kaligrafi',
                            'kelas_id' => $kelas->id,
                            'tahun_ajaran_id' => $ta->id,
                            'semester' => '1',
                        ],
                        [
                            'kategori_kegiatan_id' => $katMotorik->id,
                            'guru_id' => $guru->id,
                            'deskripsi' => 'Melatih kelenturan jari-jemari tangan dalam menggunakan gunting keselamatan dan memadukan warna.',
                            'indikator_penilaian' => 'Menggunting mengikuti garis batas pola rapi dan mewarnai tidak keluar garis.',
                            'status' => 'aktif',
                        ]
                    );
                }

                if ($katLiterasi) {
                    Kegiatan::firstOrCreate(
                        [
                            'nama_kegiatan' => 'Literasi Awal: Menyimak Kisah Nabi dan Menceritakan Kembali',
                            'kelas_id' => $kelas->id,
                            'tahun_ajaran_id' => $ta->id,
                            'semester' => '1',
                        ],
                        [
                            'kategori_kegiatan_id' => $katLiterasi->id,
                            'guru_id' => $guru->id,
                            'deskripsi' => 'Membangun daya imajinasi dan keberanian berbicara santri melalui cerita teladan nabi.',
                            'indikator_penilaian' => 'Fokus menyimak cerita dan mampu menceritakan 1 hikmah keteladanan di depan kelas.',
                            'status' => 'aktif',
                        ]
                    );
                }
            }
        }
    }
}

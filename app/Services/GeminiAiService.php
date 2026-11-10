<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GeminiAiService
{
    /**
     * Dapatkan API Key Gemini yang aktif.
     */
    public static function getActiveKey(?string $customKey = null): ?string
    {
        $key = trim($customKey ?? '');
        if (!empty($key)) {
            return $key;
        }

        $sessionKey = session('gemini_api_key');
        if (!empty($sessionKey)) {
            return trim($sessionKey);
        }

        $configKey = config('services.gemini.key');
        if (!empty($configKey)) {
            return trim($configKey);
        }

        $envKey = env('GEMINI_API_KEY') ?: env('GOOGLE_GENAI_API_KEY');
        return !empty($envKey) ? trim($envKey) : null;
    }

    /**
     * Uji koneksi API Key Gemini secara langsung.
     */
    public function testConnection(?string $customKey = null): array
    {
        $apiKey = self::getActiveKey($customKey);

        if (empty($apiKey)) {
            return [
                'success' => false,
                'source' => 'local',
                'message' => 'API Key Gemini belum disetel. Anda dapat memasukkan API Key gratis dari Google AI Studio.',
            ];
        }

        $modelsToTry = ['gemini-3.5-flash-lite', 'gemini-3.5-flash', 'gemini-3.8-flash', 'gemini-flash-latest'];

        foreach ($modelsToTry as $model) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(config('services.gemini.timeout', 15))
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => 'Halo, balas dengan satu kata: "AKTIF"']
                                ]
                            ]
                        ]
                    ]);

                if ($response->successful()) {
                    return [
                        'success' => true,
                        'model' => $model,
                        'source' => 'google-gemini-api',
                        'message' => "Alhamdulillah! Google Gemini API ({$model}) aktif dan terhubung secara resmi.",
                    ];
                }

                $err = $response->json();
                $errMsg = $err['error']['message'] ?? ('HTTP ' . $response->status());

                // If it's quota or model issue, check next model
                if (Str::contains(strtolower($errMsg), ['not found', 'unsupported'])) {
                    continue;
                }

                return [
                    'success' => false,
                    'model' => $model,
                    'source' => 'google-gemini-api',
                    'message' => 'Koneksi gagal: ' . $errMsg,
                ];
            } catch (\Exception $e) {
                // Next model or network error
            }
        }

        return [
            'success' => false,
            'source' => 'network',
            'message' => 'Tidak dapat terhubung ke server Google Gemini. Periksa koneksi internet atau gunakan mesin pedagogis internal.',
        ];
    }

    /**
     * Rapikan catatan observasi guru menjadi narasi pedagogis Islami dan rekomendasi orang tua.
     */
    public function rapikanCatatan(string $namaSantri, string $aspek, string $catatanKasar, string $tone = 'islami', ?string $customKey = null): array
    {
        $apiKey = self::getActiveKey($customKey);
        $draft = trim($catatanKasar);

        // Ekstrak nama panggilan ananda
        $namaParts = explode(' ', trim($namaSantri));
        $namaPanggilan = $namaParts[0];
        if (in_array(strtolower($namaPanggilan), ['muhammad', 'ahmad', 'siti', 'nur', 'dr.', 'drs.', 'ustadzah', 'ustadz']) && isset($namaParts[1])) {
            $namaPanggilan = $namaParts[1];
        }
        $panggilanAnanda = 'Ananda ' . $namaPanggilan;

        // Gaya bahasa yang diminta
        $toneDesc = match ($tone) {
            'formal' => 'formal pedagogis sesuai standar Kurikulum Merdeka PAUD TKIT, objektif dan berstruktur rapi',
            'ringkas' => 'ringkas, padat, lugas, mudah dipahami cepat oleh orang tua dengan poin terpenting',
            default => 'hangat, santun, Islami dengan ungkapan syukur (Alhamdulillah, InsyaAllah), apresiatif terhadap proses ananda',
        };

        if (!empty($apiKey)) {
            $models = ['gemini-3.5-flash-lite', 'gemini-3.5-flash', 'gemini-3.8-flash', 'gemini-flash-latest'];

            foreach ($models as $model) {
                try {
                    $prompt = "Anda adalah pakar psikologi anak usia dini (PAUD/TKIT) dan konsultan kurikulum Islam.\n"
                        . "Tugas Anda: Rapikan catatan observasi pengamatan guru TKIT berikut menjadi narasi yang rapi dengan gaya: {$toneDesc}.\n"
                        . "Juga berikan rekomendasi tindak lanjut yang praktis, aplikatif, dan mendidik bagi orang tua di rumah.\n\n"
                        . "DATA OBSERVASI:\n"
                        . "- Nama Santri: {$namaSantri} (Panggilan: {$panggilanAnanda})\n"
                        . "- Aspek Perkembangan: {$aspek}\n"
                        . "- Catatan Kasar Guru: {$draft}\n\n"
                        . "PETUNJUK OUTPUT:\n"
                        . "Berikan HANYA format JSON valid tanpa format markdown tambahan, dengan skema:\n"
                        . "{\n"
                        . '  "catatan_terapikan": "narasi rapi observasi guru...",' . "\n"
                        . '  "rekomendasi_ai": "rekomendasi konkret bagi orang tua di rumah..."' . "\n"
                        . "}";

                    $response = Http::withoutVerifying()
                        ->timeout(config('services.gemini.timeout', 15))
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                            'contents' => [
                                [
                                    'parts' => [
                                        ['text' => $prompt]
                                    ]
                                ]
                            ],
                            'generationConfig' => [
                                'responseMimeType' => 'application/json',
                                'temperature' => 0.7,
                            ]
                        ]);

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $textCandidate = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        if ($textCandidate) {
                            $parsed = json_decode($textCandidate, true);
                            if (!empty($parsed['catatan_terapikan']) && !empty($parsed['rekomendasi_ai'])) {
                                return [
                                    'status' => 'success',
                                    'source' => 'gemini-ai',
                                    'model' => $model,
                                    'panggilan' => $panggilanAnanda,
                                    'catatan_terapikan' => trim($parsed['catatan_terapikan']),
                                    'rekomendasi_ai' => trim($parsed['rekomendasi_ai']),
                                ];
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Fallback to next model or offline engine
                }
            }
        }

        // ============================================================
        // MESIN REFORMULASI PEDAGOGIS ISLAMI (BUILT-IN NLP ENGINE)
        // 100% Reliabel, cepat, tanpa error jika offline / kuota habis
        // ============================================================
        return $this->fallbackPedagogicalEngine($namaSantri, $panggilanAnanda, $aspek, $draft, $tone);
    }

    /**
     * Fitur AI 2: Asisten Pengumuman Sekolah TKIT Al-Kautsar
     * Membantu guru atau admin menyusun draf pengumuman kegiatan, agenda, pengingat, dan surat edaran orang tua.
     */
    public function susunPengumuman(string $kategori, string $topik, string $detail, string $target = 'Semua', ?string $customKey = null): array
    {
        $apiKey = self::getActiveKey($customKey);
        $kategori = trim($kategori ?: 'Kegiatan');
        $topik = trim($topik);
        $detail = trim($detail);

        if (!empty($apiKey)) {
            $models = ['gemini-3.5-flash-lite', 'gemini-3.5-flash', 'gemini-3.8-flash', 'gemini-flash-latest'];

            foreach ($models as $model) {
                try {
                    $prompt = "Anda adalah Staf Hubungan Masyarakat & Administrasi TKIT Al-Kautsar Kabupaten Bekasi.\n"
                        . "Tugas Anda: Susunlah draf pengumuman resmi sekolah yang rapi, santun, bernuansa Islami, hangat, dan mudah dipahami oleh pembaca.\n\n"
                        . "DATA PENGUMUMAN:\n"
                        . "- Kategori: {$kategori}\n"
                        . "- Topik/Agenda: {$topik}\n"
                        . "- Detail & Catatan Pokok: {$detail}\n"
                        . "- Sasaran Penerima: {$target}\n\n"
                        . "PETUNJUK OUTPUT:\n"
                        . "Berikan HANYA format JSON valid tanpa tanda kutip markdown:\n"
                        . "{\n"
                        . '  "judul": "Judul pengumuman menarik, sopan, dan representatif (maksimal 10 kata)",' . "\n"
                        . '  "isi": "Isi lengkap pengumuman mencakup salam pembuka islami, pengantar, poin-poin kegiatan/detail waktu/tempat/perlengkapan, penutup, dan doa."' . "\n"
                        . "}";

                    $response = Http::withoutVerifying()
                        ->timeout(config('services.gemini.timeout', 15))
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                            'contents' => [
                                [
                                    'parts' => [
                                        ['text' => $prompt]
                                    ]
                                ]
                            ],
                            'generationConfig' => [
                                'responseMimeType' => 'application/json',
                                'temperature' => 0.7,
                            ]
                        ]);

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $textCandidate = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        if ($textCandidate) {
                            $parsed = json_decode($textCandidate, true);
                            if (!empty($parsed['judul']) && !empty($parsed['isi'])) {
                                return [
                                    'status' => 'success',
                                    'source' => 'gemini-ai',
                                    'model' => $model,
                                    'judul' => trim($parsed['judul']),
                                    'isi' => trim($parsed['isi']),
                                ];
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Fallback to next model or offline engine
                }
            }
        }

        return $this->fallbackPengumumanEngine($kategori, $topik, $detail, $target);
    }

    /**
     * Fitur AI 3: AI Informasi Sekolah & Tanya Jawab Layanan TKIT Al-Kautsar
     * Berbasis FAQ resmi dan informasi sekolah yang terverifikasi.
     * Tidak membeberkan informasi pribadi santri.
     */
    public function tanyaFaqSekolah(string $pertanyaan, ?string $customKey = null): array
    {
        $apiKey = self::getActiveKey($customKey);
        $q = trim($pertanyaan);

        $knowledgeBase = "PROFIL DAN LAYANAN RESMI TKIT AL-KAUTSAR KABUPATEN BEKASI:\n"
            . "- Nama Sekolah: Taman Kanak-Kanak Islam Terpadu (TKIT) Al-Kautsar Kabupaten Bekasi.\n"
            . "- Visi: Membentuk generasi santri sholeh, cerdas, berkarakter qur'ani, mandiri, dan berakhlakul karimah sejak usia dini.\n"
            . "- Kelompok Belajar: Kelompok TK-A (usia 4-5 tahun) dan Kelompok TK-B (usia 5-6 tahun).\n"
            . "- Jam Operasional & Pembelajaran: Senin s.d. Kamis: 07.30 - 11.30 WIB; Jumat: 07.30 - 10.30 WIB. Sabtu & Ahad libur.\n"
            . "- Kurikulum: Perpaduan Kurikulum Merdeka PAUD Kemendikbudristek dengan Kurikulum Kekhasan Islam Terpadu (JSIT): Pembiasaan Sholat Dhuha berjamaah, Tahfidz Juz 30 & doa harian, Adab Islami harian, Sentra Pembelajaran (Sentra Balok, Bahan Alam, Ibadah, Main Peran, Persiapan).\n"
            . "- Prosedur Absensi & Izin/Sakit: Orang tua/wali murid dapat mengajukan izin atau konfirmasi sakit secara daring melalui portal website atau pesan wali kelas; presensi harian otomatis terekap dan ternotifikasi ke wali murid.\n"
            . "- Buku Penghubung & Perkembangan: Catatan capaian 6 aspek perkembangan anak (Agama-Moral, Fisik-Motorik, Kognitif, Bahasa, Sosial-Emosional, Seni) dicatat oleh guru dan dibagikan secara berkala kepada wali murid.\n"
            . "- Seragam Sekolah: Senin (Hijau Al-Kautsar), Selasa (Khas Batik Yayasan), Rabu (Olahraga Biru), Kamis (Baju Muslim Bebas Rapi & Sopan), Jumat (Busana Muslim Putih Bersih).\n"
            . "- Privasi & Keamanan: Data pribadi santri (NIS, alamat rumah, identitas keluarga) dilindungi dan tidak dapat dibagikan kepada publik umum. Untuk hal-hal administrasi finansial, pendaftaran santri baru (PPDB), atau konsultasi khusus, wali murid dapat menghubungi Kantor Tata Usaha TKIT Al-Kautsar.\n";

        if (!empty($apiKey)) {
            $models = ['gemini-3.5-flash-lite', 'gemini-3.5-flash', 'gemini-3.8-flash', 'gemini-flash-latest'];

            foreach ($models as $model) {
                try {
                    $prompt = "Anda adalah Petugas Layanan Informasi & FAQ Virtual TKIT Al-Kautsar Kabupaten Bekasi.\n"
                        . "Jawab pertanyaan pengguna dengan ramah, santun, bernuansa Islami (menggunakan salam), dan ringkas.\n"
                        . "PANDUAN KETAT:\n"
                        . "1. Jawab HANYA berdasarkan basis data profil dan FAQ resmi TKIT Al-Kautsar di bawah ini.\n"
                        . "2. Dilarang membeberkan atau mengarang informasi data pribadi siswa/guru perorangan.\n"
                        . "3. Jika pertanyaan di luar kewenangan informasi sekolah atau membutuhkan verifikasi dokumen rahasia, sarankan dengan santun untuk menghubungi Tata Usaha TKIT Al-Kautsar.\n\n"
                        . "BASIS PENGETAHUAN:\n{$knowledgeBase}\n\n"
                        . "PERTANYAAN PENGGUNA:\n{$q}\n\n"
                        . "JAWABAN ANDA:";

                    $response = Http::withoutVerifying()
                        ->timeout(config('services.gemini.timeout', 15))
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                            'contents' => [
                                [
                                    'parts' => [
                                        ['text' => $prompt]
                                    ]
                                ]
                            ],
                            'generationConfig' => [
                                'temperature' => 0.4,
                            ]
                        ]);

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $answer = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        if (!empty($answer)) {
                            return [
                                'status' => 'success',
                                'source' => 'gemini-ai',
                                'model' => $model,
                                'jawaban' => trim($answer),
                            ];
                        }
                    }
                } catch (\Exception $e) {
                    // Fallback to next model
                }
            }
        }

        return $this->fallbackFaqEngine($q);
    }

    /**
     * Konsultasi / Tanya Jawab AI untuk Guru Seputar Kegiatan Belajar & Karakter Anak.
     */
    public function tanyaKonsultasi(string $pertanyaan, string $konteks = '', ?string $customKey = null): array
    {
        return $this->tanyaFaqSekolah($pertanyaan, $customKey);
    }

    /**
     * Fallback Engine untuk Pengumuman Sekolah.
     */
    protected function fallbackPengumumanEngine(string $kategori, string $topik, string $detail, string $target): array
    {
        $judul = "Pengumuman " . ucfirst($kategori) . ": " . ucwords($topik);
        $isi = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\n"
            . "Segala puji bagi Allah Subhanahu wa Ta'ala yang senantiasa melimpahkan rahmat dan hidayah-Nya. Shalawat serta salam semoga tercurah kepada junjungan kita Nabi Muhammad Shallallahu 'Alaihi Wasallam.\n\n"
            . "Diberitahukan kepada seluruh " . ($target === 'Semua' ? "keluarga besar TKIT Al-Kautsar" : ($target === 'Wali Murid' ? "Ayah/Bunda wali murid TKIT Al-Kautsar" : "Ustadz dan Ustadzah TKIT Al-Kautsar")) . ", terkait agenda " . strtolower($topik) . " dengan rincian sebagai berikut:\n\n"
            . "• Agenda: " . ucfirst($topik) . "\n"
            . "• Kategori: " . ucfirst($kategori) . "\n"
            . "• Keterangan Pokok: " . ucfirst($detail) . "\n\n"
            . "Demikian informasi ini kami sampaikan. Atas perhatian, dukungan, dan kerja sama yang baik, kami ucapkan jazakumullahu khairan katsiran.\n\n"
            . "Wassalamu'alaikum Warahmatullahi Wabarakatuh.\n\n"
            . "Manajemen & Dewan Guru TKIT Al-Kautsar Kabupaten Bekasi";

        return [
            'status' => 'success',
            'source' => 'offline-template-engine',
            'model' => 'builtin-islamic-announcement',
            'judul' => $judul,
            'isi' => $isi,
        ];
    }

    /**
     * Fallback Engine untuk FAQ Sekolah.
     */
    protected function fallbackFaqEngine(string $pertanyaan): array
    {
        $q = strtolower($pertanyaan);

        if (Str::contains($q, ['jam', 'waktu', 'masuk', 'pulang', 'jadwal'])) {
            $jawaban = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nJadwal kegiatan pembelajaran di TKIT Al-Kautsar Kabupaten Bekasi adalah:\n- **Senin s.d. Kamis:** Pukul 07.30 - 11.30 WIB\n- **Jumat:** Pukul 07.30 - 10.30 WIB (Sholat Dhuha, pembinaan adab & keputrian)\n- **Sabtu & Ahad:** Libur bersama keluarga.\n\nSantri diharapkan hadir 10 menit sebelum bel masuk untuk pembiasaan salam dan sapa pagi.";
        } elseif (Str::contains($q, ['seragam', 'baju', 'pakaian'])) {
            $jawaban = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nJadwal seragam santri TKIT Al-Kautsar:\n- **Senin:** Seragam Hijau Khas Al-Kautsar\n- **Selasa:** Seragam Batik Yayasan\n- **Rabu:** Seragam Kaos Olahraga Biru\n- **Kamis:** Busana Muslim Bebas Rapi & Sopan\n- **Jumat:** Busana Muslim Putih Bersih.";
        } elseif (Str::contains($q, ['izin', 'sakit', 'alpa', 'absen', 'kehadiran'])) {
            $jawaban = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nTata cara izin/sakit di TKIT Al-Kautsar:\n1. Ayah/Bunda dapat memberitahukan izin ketidakhadiran ananda secara online melalui Portal Wali Murid pada website ini.\n2. Presensi ananda akan langsung tercatat otomatis oleh guru kelas dan riwayat kehadiran dapat dipantau setiap hari.\n3. Bila sakit lebih dari 3 hari, mohon melampirkan surat keterangan dokter.";
        } elseif (Str::contains($q, ['kurikulum', 'sentra', 'program', 'tahfidz'])) {
            $jawaban = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nTKIT Al-Kautsar memadukan **Kurikulum Merdeka PAUD** dengan **Karakter Islam Terpadu (JSIT)** yang mencakup:\n- Pembiasaan Adab & Sholat Dhuha berjamaah setiap hari\n- Program Tahfidz Juz 30 dan hafalan hadits/doa harian\n- Pembelajaran Berbasis Sentra (Sentra Balok, Bahan Alam, Main Peran, Ibadah, dan Persiapan)\n- Literasi dan Numerasi Bermakna sesuai usia dini.";
        } else {
            $jawaban = "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nTerima kasih atas pertanyaan Ayah/Bunda. Terkait hal tersebut, sistem informasi TKIT Al-Kautsar melayani administrasi presensi, buku penghubung perkembangan santri, dan papan warta sekolah.\n\nUntuk informasi pendaftaran santri baru (PPDB), administrasi keuangan, atau konsultasi khusus dengan kepala sekolah, Ayah/Bunda dapat menghubungi Kantor Tata Usaha TKIT Al-Kautsar atau berkunjung langsung pada jam kerja (07.30 - 13.00 WIB).";
        }

        return [
            'status' => 'success',
            'source' => 'offline-faq-engine',
            'model' => 'builtin-faq-knowledgebase',
            'jawaban' => $jawaban,
        ];
    }

    /**
     * Mesin NLP Pedagogis Berkarakter Islami bawaan aplikasi.
     */
    protected function fallbackPedagogicalEngine(string $namaSantri, string $panggilanAnanda, string $aspek, string $catatanKasar, string $tone): array
    {
        $cleanDraft = rtrim($catatanKasar, '.');
        $lowerDraft = strtolower($cleanDraft);

        if ($tone === 'formal') {
            $prefix = "Berdasarkan hasil observasi pada indikator capaian {$aspek}, {$panggilanAnanda} memperlihatkan perkembangan yang selaras dengan tahapan usianya. ";
            $closing = " Guru terus melakukan pemantauan berkala guna memfasilitasi optimalisasi potensi ananda.";
        } elseif ($tone === 'ringkas') {
            $prefix = "Capaian {$aspek}: {$panggilanAnanda} ";
            $closing = " (Proses belajar berjalan optimal).";
        } else {
            $prefix = "Alhamdulillah, dalam kegiatan observasi aspek {$aspek}, {$panggilanAnanda} memperlihatkan perkembangan yang sangat baik dan membahagiakan. ";
            $closing = " Hal ini mencerminkan semangat belajar dan adab baik ananda yang senantiasa tumbuh positif.";
        }

        $pujianTambahan = "";
        if (Str::contains($lowerDraft, ['hafal', 'surat', 'doa', 'sholat', 'hijaiyah', 'mengaji', 'iqro'])) {
            $pujianTambahan = "Daya ingat dan kecintaan ananda terhadap lantunan ayat suci Al-Qur'an serta doa harian semakin terlihat mengakar. ";
        } elseif (Str::contains($lowerDraft, ['gunting', 'tulis', 'gambar', 'lari', 'lompat', 'motorik', 'pensil'])) {
            $pujianTambahan = "Kelenturan fisik motorik dan koordinasi mata-tangan ananda berkembang dengan baik dan gesit. ";
        } elseif (Str::contains($lowerDraft, ['hitung', 'angka', 'bentuk', 'warna', 'logika', 'puzzle'])) {
            $pujianTambahan = "Rasa ingin tahu dan pemahaman konsep logika logika-kognitif ananda sangat aktif dan eksploratif. ";
        } elseif (Str::contains($lowerDraft, ['bicara', 'cerita', 'tanya', 'bahasa', 'kosa kata'])) {
            $pujianTambahan = "Kemampuan artikulasi verbal dan keberanian berkomunikasi ananda semakin kaya serta santun. ";
        } elseif (Str::contains($lowerDraft, ['teman', 'berbagi', 'antri', 'mandiri', 'tolong', 'sabar'])) {
            $pujianTambahan = "Sikap empati, adab mengantre, dan kemandirian ananda bersama teman sebaya patut disyukuri bersama. ";
        }

        $coreSentence = "Melalui pendampingan di kelas, terpantau bahwa " . lcfirst($cleanDraft) . "." . $closing;
        $hasilCatatan = $prefix . $pujianTambahan . $coreSentence;

        // Peta rekomendasi ramah orang tua
        $rekomendasiMap = [
            'Nilai Agama & Moral' => "Disarankan ayah dan bunda melanjutkan pembiasaan muraja'ah surat pendek serta membimbing doa adab harian dengan penuh kasih sayang dan apresiasi di rumah.",
            'Fisik & Motorik' => "Disarankan memberikan stimulasi motorik lanjutan di rumah, seperti meronce, melipat origami, bermain plastisin, atau kegiatan luar ruang yang menguatkan ketangkasan gerak ananda.",
            'Kognitif & Logika' => "Ajak ananda berinteraksi dengan permainan edukatif yang mengasah logika seperti menyusun balok, mengelompokkan benda, dan berhitung riang saat berkegiatan sehari-hari.",
            'Bahasa & Literasi' => "Luangkan waktu 10-15 menit sebelum istirahat malam untuk membacakan buku cerita sirah nabi bergambar dan berdialog aktif mengenai hikmah kebaikan ceritanya.",
            'Sosial Emosional & Kemandirian' => "Berikan keteladanan lemah lembut dan kesempatan ananda untuk mandiri dalam merapikan barang pribadinya sambil memberikan apresiasi hangat.",
            'Seni & Kreativitas' => "Fasilitasi minat ananda dengan menyediakan media kreasi (mewarnai, menggambar bebas, atau menempel) serta hargai setiap hasil karya ananda.",
        ];

        $hasilRekomendasi = $rekomendasiMap[$aspek] ?? "Lanjutkan pendampingan penuh kasih sayang di rumah agar sinergi pendidikan antara sekolah dan keluarga terus berjalan selaras.";

        return [
            'status' => 'success',
            'source' => 'pedagogical-engine',
            'model' => 'offline-nlp-islami',
            'panggilan' => $panggilanAnanda,
            'catatan_terapikan' => $hasilCatatan,
            'rekomendasi_ai' => $hasilRekomendasi,
        ];
    }

    /**
     * Proses otomatis surat izin / sakit dari wali murid menggunakan AI:
     * - Merapikan alasan izin/sakit menjadi catatan presensi resmi
     * - Menyusun doa Islami dan balasan hangat ke orang tua
     * - Menghasilkan ringkasan padat untuk pemberitahuan ke ustadz/ustadzah
     */
    public function prosesSuratIzin(string $namaSantri, string $status, string $alasanKasar, string $tanggal, ?string $customKey = null): array
    {
        $apiKey = self::getActiveKey($customKey);
        $draft = trim($alasanKasar);
        $statusLabel = $status === 'sakit' ? 'Sakit' : 'Izin';
        $tglFormat = \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y');

        if (!empty($apiKey)) {
            $models = ['gemini-2.5-flash-lite', 'gemini-2.5-flash', 'gemini-1.5-flash', 'gemini-2.0-flash'];

            foreach ($models as $model) {
                try {
                    $prompt = "Anda adalah Asisten Administrasi Sekolah TKIT Al-Kautsar.\n"
                        . "Orang tua santri ({$namaSantri}) mengirimkan surat pemberitahuan {$statusLabel} untuk tanggal {$tglFormat}.\n"
                        . "Pesan dari Orang Tua: '{$draft}'\n\n"
                        . "Tugas Anda menyusun respon yang profesional, santun, dan bernuansa Islami:\n"
                        . "1. catatan_resmi: Buat catatan formal ringkas untuk buku presensi kelas (maksimal 12 kata, contoh: 'Sakit demam, istirahat di rumah (Surat Wali).'). DILARANG mencantumkan kata '[AI]'.\n"
                        . "2. pesan_ke_guru: Buat ringkasan informasi yang jelas dan santun untuk notifikasi ustadz/ustadzah wali kelas.\n"
                        . "3. balasan_ke_wali: Buat pesan balasan hangat, sopan, dan Islami kepada orang tua (sertakan doa Syafakallah/Syafakillah bila sakit, atau doa kelancaran urusan bila izin).\n\n"
                        . "Keluarkan HANYA format JSON valid tanpa markdown tambahan:\n"
                        . "{\n"
                        . '  "catatan_resmi": "...",' . "\n"
                        . '  "pesan_ke_guru": "...",' . "\n"
                        . '  "balasan_ke_wali": "..."' . "\n"
                        . "}";

                    $response = Http::timeout(8)->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt]
                                ]
                            ]
                        ],
                        'generationConfig' => [
                            'responseMimeType' => 'application/json',
                            'temperature' => 0.4,
                        ]
                    ]);

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $textCandidate = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        if ($textCandidate) {
                            $parsed = json_decode($textCandidate, true);
                            if (!empty($parsed['catatan_resmi']) && !empty($parsed['pesan_ke_guru'])) {
                                return [
                                    'status' => 'success',
                                    'source' => 'gemini-ai',
                                    'catatan_resmi' => trim($parsed['catatan_resmi']),
                                    'pesan_ke_guru' => trim($parsed['pesan_ke_guru']),
                                    'balasan_ke_wali' => trim($parsed['balasan_ke_wali'] ?? ''),
                                ];
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Fallback to internal engine
                }
            }
        }

        // ==========================================
        // FALLBACK ENGINE CEPAT, NATURAL & BERKUALITAS TINGGI
        // ==========================================
        if ($status === 'sakit') {
            $catatanResmi = "Sakit: " . ucfirst(rtrim($draft, '.')) . " (Pemberitahuan Wali Santri).";
            $pesanGuru = "Wali santri mengabarkan ananda {$namaSantri} berhalangan hadir karena sakit pada {$tglFormat}. Keterangan: '{$draft}'. Status kehadiran telah langsung tercatat pada buku presensi kelas.";
            $balasanWali = "Jazakumullahu khairan Ayah/Bunda. Pemberitahuan telah kami terima dan tercatat pada presensi sekolah. Semoga ananda {$namaSantri} lekas sembuh (Syafakallah/Syafakillah thohurun insyaAllah) dan dapat kembali ceria belajar bersama teman-teman.";
        } else {
            $catatanResmi = "Izin: " . ucfirst(rtrim($draft, '.')) . " (Pemberitahuan Wali Santri).";
            $pesanGuru = "Wali santri mengajukan izin ketidakhadiran ananda {$namaSantri} pada {$tglFormat}. Keperluan: '{$draft}'. Status kehadiran telah langsung tercatat pada buku presensi kelas.";
            $balasanWali = "Jazakumullahu khairan Ayah/Bunda. Surat izin ananda {$namaSantri} telah kami terima dan tercatat di presensi sekolah. Semoga Allah Ta'ala senantiasa melancarkan urusan keluarga Ayah dan Bunda.";
        }

        return [
            'status' => 'success',
            'source' => 'pedagogical-engine',
            'catatan_resmi' => $catatanResmi,
            'pesan_ke_guru' => $pesanGuru,
            'balasan_ke_wali' => $balasanWali,
        ];
    }
}

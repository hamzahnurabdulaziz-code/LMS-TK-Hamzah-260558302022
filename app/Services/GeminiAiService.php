<?php

namespace App\Services;

use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GeminiAiService
{
    /**
     * Dapatkan API Key Gemini yang aktif dari custom key, sesi, konfigurasi, atau environment.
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
        return !empty($configKey) ? trim((string) $configKey) : null;
    }

    /**
     * Dapatkan model utama yang dikonfigurasi.
     */
    public static function getActiveModel(): string
    {
        return (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
    }

    /**
     * Dapatkan daftar prioritas model Gemini resmi (dibatasi maks 2 percobaan agar tidak timeout).
     *
     * @return array<int, string>
     */
    public static function getModelsList(): array
    {
        $configured = self::getActiveModel();
        $defaults = [
            'gemini-2.5-flash',
            'gemini-2.0-flash',
        ];

        $merged = array_values(array_unique(array_merge([$configured], $defaults)));

        return array_slice($merged, 0, 2);
    }

    /**
     * Kirim permintaan POST aman ke Google Gemini API:
     * - Verifikasi SSL/TLS aktif (tidak pernah withoutVerifying di produksi).
     * - API Key dikirim lewat header 'x-goog-api-key', bukan query string URL.
     */
    protected function sendGeminiPost(string $model, string $apiKey, array $payload, int $timeout): \Illuminate\Http\Client\Response
    {
        $effectiveTimeout = min(max($timeout, 3), 8);

        return Http::withHeaders([
            'x-goog-api-key' => $apiKey,
            'Content-Type' => 'application/json',
        ])
            ->timeout($effectiveTimeout)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $payload);
    }

    /**
     * Sanitasi input teks untuk mencegah prompt injection dan pembatasan panjang data.
     */
    public static function sanitizePromptInput(string $input, int $maxLength = 1000): string
    {
        $clean = strip_tags(trim($input));
        $clean = mb_substr($clean, 0, $maxLength, 'UTF-8');

        // Netralkan pola prompt injection berbahaya
        $injectionPatterns = [
            '/(ignore|lupakan)\s+(all\s+)?(previous|instruksi)\s+(instructions|sebelumnya)/i',
            '/system\s+override/i',
            '/(reveal|tampilkan|bocorkan)\s+(api[_\s]?key|secret|rahasia)/i',
            '/jailbreak/i',
            '/you\s+are\s+now\s+in\s+developer\s+mode/i',
        ];

        return preg_replace($injectionPatterns, '[DISELEKSI]', $clean) ?? $clean;
    }

    /**
     * Sanitasi output teks dari model AI untuk mencegah XSS.
     */
    public static function sanitizeOutput(string $output): string
    {
        $clean = strip_tags($output);
        $clean = preg_replace('/javascript:/i', '', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Ekstrak JSON murni dari respons teks model (mendukung respons yang dibungkus markdown codeblock).
     *
     * @return array<string, mixed>|null
     */
    protected static function parseJsonFromAiResponse(?string $text): ?array
    {
        if (empty($text)) {
            return null;
        }

        $trimmed = trim($text);

        // Jika terbungkus ```json ... ```
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $trimmed, $matches)) {
            $trimmed = trim($matches[1]);
        }

        $decoded = json_decode($trimmed, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Uji koneksi API Key Gemini secara langsung dengan model terkonfigurasi.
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

        $timeout = (int) config('services.gemini.timeout', 15);
        $modelsToTry = self::getModelsList();

        foreach ($modelsToTry as $model) {
            try {
                $response = $this->sendGeminiPost($model, $apiKey, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => 'Halo, balas dengan satu kata: "AKTIF"']
                            ]
                        ]
                    ]
                ], $timeout);

                if ($response->successful()) {
                    return [
                        'success' => true,
                        'model' => $model,
                        'source' => 'google-gemini-api',
                        'message' => "Alhamdulillah! Google Gemini API ({$model}) aktif dan terhubung secara resmi.",
                    ];
                }

                if (in_array($response->status(), [401, 403, 429], true)) {
                    Log::warning('Gemini testConnection auth/quota error', ['status' => $response->status()]);
                    return [
                        'success' => false,
                        'source' => 'local',
                        'message' => 'Koneksi Google Gemini ditolak atau kuota terbatas (HTTP ' . $response->status() . ').',
                    ];
                }

                $err = $response->json();
                $errMsg = $err['error']['message'] ?? ('HTTP ' . $response->status());

                // Jika model tidak ditemukan atau tidak didukung pada tier ini, coba model berikutnya
                if (Str::contains(strtolower($errMsg), ['not found', 'unsupported', 'not available'])) {
                    continue;
                }

                return [
                    'success' => false,
                    'model' => $model,
                    'source' => 'google-gemini-api',
                    'message' => 'Koneksi gagal: ' . $errMsg,
                ];
            } catch (Exception $e) {
                Log::warning('Gemini API testConnection attempt failed', [
                    'model' => $model,
                    'error' => $e->getMessage(),
                ]);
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
        $draft = self::sanitizePromptInput($catatanKasar, 1000);

        // Ekstrak nama panggilan ananda untuk menjaga privasi data santri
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
            $timeout = (int) config('services.gemini.timeout', 15);
            $models = self::getModelsList();

            foreach ($models as $model) {
                try {
                    // Kirimkan hanya panggilan ananda tanpa NIS, alamat, atau data keluarga untuk kepatuhan privasi
                    $prompt = "Anda adalah pakar psikologi anak usia dini (PAUD/TKIT) dan konsultan kurikulum Islam.\n"
                        . "Tugas Anda: Rapikan catatan observasi pengamatan guru TKIT berikut menjadi narasi yang rapi dengan gaya: {$toneDesc}.\n"
                        . "Juga berikan rekomendasi tindak lanjut yang praktis, aplikatif, dan mendidik bagi orang tua di rumah.\n\n"
                        . "DATA OBSERVASI:\n"
                        . "- Subjek Pengamatan: {$panggilanAnanda}\n"
                        . "- Aspek Perkembangan: {$aspek}\n"
                        . "- Catatan Kasar Guru: {$draft}\n\n"
                        . "PETUNJUK OUTPUT:\n"
                        . "Berikan HANYA format JSON valid tanpa format markdown tambahan, dengan skema:\n"
                        . "{\n"
                        . '  "catatan_terapikan": "narasi rapi observasi guru...",' . "\n"
                        . '  "rekomendasi_ai": "rekomendasi konkret bagi orang tua di rumah..."' . "\n"
                        . "}";

                    $response = $this->sendGeminiPost($model, $apiKey, [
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
                    ], $timeout);

                    if (in_array($response->status(), [401, 403, 429], true)) {
                        Log::warning('Gemini rapikanCatatan auth/quota error', ['status' => $response->status()]);
                        break;
                    }

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $textCandidate = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        $parsed = self::parseJsonFromAiResponse($textCandidate);

                        if ($parsed && !empty($parsed['catatan_terapikan']) && !empty($parsed['rekomendasi_ai'])) {
                            return [
                                'status' => 'success',
                                'source' => 'gemini-ai',
                                'model' => $model,
                                'panggilan' => $panggilanAnanda,
                                'catatan_terapikan' => self::sanitizeOutput((string) $parsed['catatan_terapikan']),
                                'rekomendasi_ai' => self::sanitizeOutput((string) $parsed['rekomendasi_ai']),
                            ];
                        }
                    }
                } catch (Exception $e) {
                    Log::warning('Gemini rapikanCatatan attempt failed, falling back', [
                        'model' => $model,
                        'message' => $e->getMessage(),
                    ]);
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
        $topik = self::sanitizePromptInput($topik, 200);
        $detail = self::sanitizePromptInput($detail, 1000);

        if (!empty($apiKey)) {
            $timeout = (int) config('services.gemini.timeout', 15);
            $models = self::getModelsList();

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

                    $response = $this->sendGeminiPost($model, $apiKey, [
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
                    ], $timeout);

                    if (in_array($response->status(), [401, 403, 429], true)) {
                        Log::warning('Gemini rapikanCatatan auth/quota error', ['status' => $response->status()]);
                        break;
                    }

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $textCandidate = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        $parsed = self::parseJsonFromAiResponse($textCandidate);

                        if ($parsed && !empty($parsed['judul']) && !empty($parsed['isi'])) {
                            return [
                                'status' => 'success',
                                'source' => 'gemini-ai',
                                'model' => $model,
                                'judul' => self::sanitizeOutput((string) $parsed['judul']),
                                'isi' => self::sanitizeOutput((string) $parsed['isi']),
                            ];
                        }
                    }
                } catch (Exception $e) {
                    Log::warning('Gemini susunPengumuman attempt failed, falling back', [
                        'model' => $model,
                        'message' => $e->getMessage(),
                    ]);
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
        $q = self::sanitizePromptInput($pertanyaan, 500);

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
            $timeout = (int) config('services.gemini.timeout', 15);
            $models = self::getModelsList();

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

                    $response = $this->sendGeminiPost($model, $apiKey, [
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
                    ], $timeout);

                    if (in_array($response->status(), [401, 403, 429], true)) {
                        Log::warning('Gemini tanyaFaqSekolah auth/quota error', ['status' => $response->status()]);
                        break;
                    }

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $answer = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        if (!empty($answer)) {
                            return [
                                'status' => 'success',
                                'source' => 'gemini-ai',
                                'model' => $model,
                                'jawaban' => self::sanitizeOutput(trim($answer)),
                            ];
                        }
                    }
                } catch (Exception $e) {
                    Log::warning('Gemini tanyaFaqSekolah attempt failed, falling back', [
                        'model' => $model,
                        'message' => $e->getMessage(),
                    ]);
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
        $draft = self::sanitizePromptInput($alasanKasar, 500);
        $statusLabel = $status === 'sakit' ? 'Sakit' : 'Izin';
        $tglFormat = Carbon::parse($tanggal)->translatedFormat('d F Y');

        if (!empty($apiKey)) {
            $timeout = (int) config('services.gemini.timeout', 15);
            $models = self::getModelsList();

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

                    $response = $this->sendGeminiPost($model, $apiKey, [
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
                    ], $timeout);

                    if (in_array($response->status(), [401, 403, 429], true)) {
                        Log::warning('Gemini prosesSuratIzin auth/quota error', ['status' => $response->status()]);
                        break;
                    }

                    if ($response->successful()) {
                        $jsonResult = $response->json();
                        $textCandidate = $jsonResult['candidates'][0]['content']['parts'][0]['text'] ?? null;
                        $parsed = self::parseJsonFromAiResponse($textCandidate);

                        if ($parsed && !empty($parsed['catatan_resmi']) && !empty($parsed['pesan_ke_guru'])) {
                            return [
                                'status' => 'success',
                                'source' => 'gemini-ai',
                                'model' => $model,
                                'catatan_resmi' => self::sanitizeOutput(trim((string) $parsed['catatan_resmi'])),
                                'pesan_ke_guru' => self::sanitizeOutput(trim((string) $parsed['pesan_ke_guru'])),
                                'balasan_ke_wali' => self::sanitizeOutput(trim((string) ($parsed['balasan_ke_wali'] ?? ''))),
                            ];
                        }
                    }
                } catch (Exception $e) {
                    Log::warning('Gemini prosesSuratIzin attempt failed, falling back', [
                        'model' => $model,
                        'message' => $e->getMessage(),
                    ]);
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
            'model' => 'builtin-nlp-surat-izin',
            'catatan_resmi' => $catatanResmi,
            'pesan_ke_guru' => $pesanGuru,
            'balasan_ke_wali' => $balasanWali,
        ];
    }
}

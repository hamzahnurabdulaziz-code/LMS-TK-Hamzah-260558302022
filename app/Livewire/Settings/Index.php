<?php

namespace App\Livewire\Settings;

use App\Models\AuditLog;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Index extends Component
{
    public string $mailMailer = '';
    public string $mailHost = '';
    public string $mailPort = '';
    public string $mailEncryption = '';
    public string $mailUsernameMasked = '';
    public string $mailFromAddress = '';
    public string $mailFromName = '';
    public bool $hasSmtpPassword = false;

    public string $testStatus = '';
    public string $testLevel = '';
    public ?float $testLatencyMs = null;

    // Identitas Sekolah & Parameter Rapor (SchoolSetting)
    public string $schoolName = '';
    public string $schoolNpsn = '';
    public string $schoolCity = '';
    public string $schoolAddress = '';
    public string $principalName = '';
    public string $principalNip = '';
    public string $activeSemester = '1';

    public function mount(): void
    {
        $this->authorizeAdmin();
        $this->loadMailConfiguration();
        $this->loadSchoolSettings();
    }

    protected function authorizeAdmin(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->isAdmin() && $user->isAccountActive(), 403, 'Halaman pengaturan sistem hanya dapat diakses oleh Administrator aktif.');
    }

    protected function loadMailConfiguration(): void
    {
        $this->mailMailer = (string) config('mail.default', 'log');
        $this->mailHost = (string) config('mail.mailers.smtp.host', '');
        $this->mailPort = (string) config('mail.mailers.smtp.port', '587');
        $scheme = (string) (config('mail.mailers.smtp.scheme') ?? config('mail.mailers.smtp.encryption') ?? '');
        $this->mailEncryption = $scheme !== '' ? strtoupper($scheme) : ((int) $this->mailPort === 465 ? 'SSL/TLS' : 'STARTTLS/PLAIN');

        $rawUsername = trim((string) config('mail.mailers.smtp.username', ''));
        $this->mailUsernameMasked = $this->maskIdentifier($rawUsername);
        $this->hasSmtpPassword = trim((string) config('mail.mailers.smtp.password', '')) !== '';

        $this->mailFromAddress = (string) config('mail.from.address', '');
        $this->mailFromName = (string) config('mail.from.name', config('school.nama', 'TKIT Al-Kautsar'));
    }

    protected function loadSchoolSettings(): void
    {
        $this->schoolName = (string) SchoolSetting::getValue('school_name', config('school.nama', 'TKIT Al-Kautsar'));
        $this->schoolNpsn = (string) SchoolSetting::getValue('school_npsn', config('school.npsn', ''));
        $this->schoolCity = (string) SchoolSetting::getValue('school_city', config('school.kota_terbit_rapor', 'Kabupaten Bekasi'));
        $this->schoolAddress = (string) SchoolSetting::getValue('school_address', config('school.alamat', ''));
        $this->principalName = (string) SchoolSetting::getValue('school_principal_name', config('school.kepala_sekolah', ''));
        $this->principalNip = (string) SchoolSetting::getValue('school_principal_nip', config('school.kepala_sekolah_nip', ''));
        $this->activeSemester = (string) SchoolSetting::getValue('school_active_semester', (string) config('school.semester_aktif', 1));
    }

    protected function maskIdentifier(string $value): string
    {
        if ($value === '') {
            return '(belum diset)';
        }

        if (str_contains($value, '@')) {
            [$local, $domain] = explode('@', $value, 2);
            $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

            return $visible . '***@' . $domain;
        }

        $visible = mb_substr($value, 0, min(2, mb_strlen($value)));

        return $visible . str_repeat('*', max(3, min(8, mb_strlen($value) - 2)));
    }

    public function testConnection(): void
    {
        $this->authorizeAdmin();
        $this->loadMailConfiguration();
        $this->testLatencyMs = null;

        $mailer = strtolower(trim($this->mailMailer));

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->testLevel = 'info';
            $this->testStatus = sprintf(
                'MODE %s AKTIF — Pengiriman email dicatat secara lokal (%s) dan tidak dikirim keluar melalui jaringan SMTP eksternal.',
                strtoupper($mailer),
                $mailer === 'log' ? 'storage/logs/laravel.log' : 'array in-memory'
            );
            AuditLog::log('test_mail_config', 'settings', null, "Uji transport email: mode {$mailer} (lokal)");

            return;
        }

        if ($mailer !== 'smtp') {
            $configuredFrom = filter_var($this->mailFromAddress, FILTER_VALIDATE_EMAIL) !== false;
            $this->testLevel = $configuredFrom ? 'info' : 'warning';
            $this->testStatus = $configuredFrom
                ? "DRIVER {$this->mailMailer} TERKONFIGURASI — Pengirim {$this->mailFromAddress} terdaftar; verifikasi pengiriman API driver dilakukan saat dispatch."
                : "BELUM LENGKAP — Alamat pengirim (MAIL_FROM_ADDRESS) belum valid untuk driver {$this->mailMailer}.";
            AuditLog::log('test_mail_config', 'settings', null, "Uji konfigurasi driver non-SMTP: {$mailer}");

            return;
        }

        $host = trim($this->mailHost);
        $port = (int) $this->mailPort;

        if ($host === '' || $port <= 0 || $port > 65535) {
            $this->testLevel = 'error';
            $this->testStatus = 'BELUM DIKONFIGURASI — MAIL_HOST atau MAIL_PORT belum diatur dengan benar pada environment (.env) server.';
            AuditLog::log('test_mail_config', 'settings', null, 'Uji SMTP gagal: host/port kosong atau tidak valid');

            return;
        }

        $transportPrefix = ($port === 465 || str_contains(strtolower($this->mailEncryption), 'ssl')) ? 'ssl://' : 'tcp://';
        $start = microtime(true);
        $errno = 0;
        $errstr = '';

        $socket = @stream_socket_client(
            "{$transportPrefix}{$host}:{$port}",
            $errno,
            $errstr,
            3,
            STREAM_CLIENT_CONNECT
        );

        $this->testLatencyMs = round((microtime(true) - $start) * 1000, 2);

        if (!is_resource($socket)) {
            $this->testLevel = 'error';
            $cleanReason = $errno > 0 ? "Kode {$errno}" : 'Timeout / Jaringan Diblokir';
            $this->testStatus = "GAGAL KONEKSI SMTP ({$cleanReason}) — Tidak dapat membuka koneksi ke {$host}:{$port}. Periksa MAIL_HOST, MAIL_PORT, atau firewall keluar hosting.";
            AuditLog::log('test_mail_config', 'settings', null, "Uji koneksi SMTP gagal ke {$host}:{$port} ({$cleanReason})");

            return;
        }

        stream_set_timeout($socket, 3);
        $banner = (string) @fgets($socket, 512);
        @fwrite($socket, "QUIT\r\n");
        @fclose($socket);

        if (str_starts_with(trim($banner), '220')) {
            $credNote = ($this->mailUsernameMasked !== '(belum diset)' && $this->hasSmtpPassword)
                ? 'Kredensial autentikasi SMTP terdeteksi.'
                : 'Perhatian: Username/Password SMTP belum lengkap di .env.';
            $this->testLevel = ($this->mailUsernameMasked !== '(belum diset)' && $this->hasSmtpPassword) ? 'success' : 'warning';
            $this->testStatus = "PASS — Server SMTP {$host}:{$port} merespons handshake 220 dalam {$this->testLatencyMs} ms. {$credNote}";
            AuditLog::log('test_mail_config', 'settings', null, "Uji koneksi SMTP berhasil (220) ke {$host}:{$port} ({$this->testLatencyMs} ms)");

            return;
        }

        $this->testLevel = 'warning';
        $this->testStatus = "TERHUBUNG TANPA BANNER 220 — Port {$host}:{$port} terbuka ({$this->testLatencyMs} ms), namun respons awal tidak standar SMTP.";
        AuditLog::log('test_mail_config', 'settings', null, "Uji koneksi SMTP port terbuka tanpa banner 220 di {$host}:{$port}");
    }

    public function saveSchoolIdentity(): void
    {
        $this->authorizeAdmin();

        $validated = $this->validate([
            'schoolName' => ['required', 'string', 'max:150'],
            'schoolNpsn' => ['nullable', 'string', 'max:30'],
            'schoolCity' => ['required', 'string', 'max:100'],
            'schoolAddress' => ['nullable', 'string', 'max:500'],
            'principalName' => ['nullable', 'string', 'max:150'],
            'principalNip' => ['nullable', 'string', 'max:50'],
            'activeSemester' => ['required', 'in:1,2'],
        ], [
            'schoolName.required' => 'Nama satuan pendidikan wajib diisi.',
            'schoolCity.required' => 'Kota penerbitan rapor wajib diisi.',
            'activeSemester.in' => 'Semester aktif harus bernilai 1 (Ganjil) atau 2 (Genap).',
        ]);

        $userId = Auth::id();
        SchoolSetting::setValue('school_name', trim($validated['schoolName']), 'identity', $userId);
        SchoolSetting::setValue('school_npsn', trim((string) ($validated['schoolNpsn'] ?? '')), 'identity', $userId);
        SchoolSetting::setValue('school_city', trim($validated['schoolCity']), 'identity', $userId);
        SchoolSetting::setValue('school_address', trim((string) ($validated['schoolAddress'] ?? '')), 'identity', $userId);
        SchoolSetting::setValue('school_principal_name', trim((string) ($validated['principalName'] ?? '')), 'identity', $userId);
        SchoolSetting::setValue('school_principal_nip', trim((string) ($validated['principalNip'] ?? '')), 'identity', $userId);
        SchoolSetting::setValue('school_active_semester', $validated['activeSemester'], 'academic', $userId);

        AuditLog::log('update', 'school_settings', null, 'Memperbarui pengaturan identitas sekolah & parameter rapor');
        session()->flash('success', 'Pengaturan identitas sekolah dan parameter akademik berhasil disimpan.');
    }

    public function render()
    {
        $this->authorizeAdmin();

        return view('livewire.settings.index');
    }
}

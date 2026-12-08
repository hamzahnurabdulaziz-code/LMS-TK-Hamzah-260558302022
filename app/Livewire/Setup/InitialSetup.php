<?php

namespace App\Livewire\Setup;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\Kegiatan;
use App\Models\Kelas;
use App\Models\SchoolSetting;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class InitialSetup extends Component
{
    public int $currentStep = 1;

    // Step 1: Identitas Sekolah
    public string $schoolName = '';
    public string $schoolFoundation = '';
    public string $schoolAddress = '';
    public string $schoolPhone = '';
    public string $schoolEmail = '';
    public string $principalName = '';

    // Step 2: Tahun Ajaran Aktif
    public string $taNama = '';
    public string $taMulai = '';
    public string $taSelesai = '';

    // Step 4: Tambah Kelas cepat
    public string $newKelasNama = '';
    public string $newKelasTingkat = 'TK-A';
    public int $newKelasKapasitas = 20;

    // Step 5: Tentukan Wali Kelas cepat
    public ?int $assignKelasId = null;
    public ?int $assignGuruId = null;

    public function mount(): void
    {
        $user = Auth::user();
        if (!$user || !$user->isAdmin()) {
            abort(403, 'Hanya Administrator sekolah yang dapat mengakses Setup Awal Sekolah.');
        }

        $this->schoolName = (string) SchoolSetting::getValue('school_name', 'TKIT Al-Kautsar');
        $this->schoolFoundation = (string) SchoolSetting::getValue('school_foundation', 'Yayasan Pendidikan Islam Al-Kautsar');
        $this->schoolAddress = (string) SchoolSetting::getValue('school_address', 'Kabupaten Bekasi, Jawa Barat');
        $this->schoolPhone = (string) SchoolSetting::getValue('school_phone', '');
        $this->schoolEmail = (string) SchoolSetting::getValue('school_email', 'info@tkit-alkautsar.sch.id');
        $this->principalName = (string) SchoolSetting::getValue(
            'principal_name',
            SchoolSetting::getValue('school_principal', '')
        );

        $activeTa = TahunAjaran::active();
        if ($activeTa) {
            $this->taNama = $activeTa->nama;
            $this->taMulai = $activeTa->tanggal_mulai?->format('Y-m-d') ?? '';
            $this->taSelesai = $activeTa->tanggal_selesai?->format('Y-m-d') ?? '';
        } else {
            $y = (int) date('Y');
            $this->taNama = $y . '/' . ($y + 1);
            $this->taMulai = $y . '-07-01';
            $this->taSelesai = ($y + 1) . '-06-30';
        }

        $savedStep = (int) SchoolSetting::getValue('initial_setup_last_step', 1);
        if ($savedStep >= 1 && $savedStep <= 9) {
            $this->currentStep = $savedStep;
        }
    }

    public function goToStep(int $step): void
    {
        $this->authorizeAdmin();
        if ($step < 1 || $step > 9) {
            return;
        }
        $this->currentStep = $step;
        SchoolSetting::setValue('initial_setup_last_step', (string) $step, 'setup', Auth::id());
    }

    public function saveIdentity(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'schoolName' => ['required', 'string', 'max:150'],
            'schoolFoundation' => ['nullable', 'string', 'max:150'],
            'schoolAddress' => ['required', 'string', 'max:255'],
            'schoolPhone' => ['nullable', 'string', 'max:30'],
            'schoolEmail' => ['nullable', 'email', 'max:120'],
            'principalName' => ['nullable', 'string', 'max:150'],
        ]);

        $uid = Auth::id();
        SchoolSetting::setValue('school_name', trim($this->schoolName), 'identity', $uid);
        SchoolSetting::setValue('school_foundation', trim($this->schoolFoundation), 'identity', $uid);
        SchoolSetting::setValue('school_address', trim($this->schoolAddress), 'identity', $uid);
        SchoolSetting::setValue('school_phone', trim($this->schoolPhone), 'identity', $uid);
        SchoolSetting::setValue('school_email', trim($this->schoolEmail), 'identity', $uid);
        // Kunci kanonik 'principal_name' dipakai oleh Pengaturan Sekolah & seluruh kop/TTD cetak;
        // 'school_principal' tetap disinkronkan untuk kompatibilitas data lama.
        SchoolSetting::setValue('principal_name', trim($this->principalName), 'identity', $uid);
        SchoolSetting::setValue('school_principal', trim($this->principalName), 'identity', $uid);

        AuditLog::log('setup_update', 'school_settings', null, "Memperbarui identitas sekolah: {$this->schoolName}", $uid);
        session()->flash('success', 'Identitas sekolah berhasil disimpan ke MySQL.');
        $this->goToStep(2);
    }

    public function saveTahunAjaran(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'taNama' => ['required', 'string', 'max:60'],
            'taMulai' => ['required', 'date'],
            'taSelesai' => ['required', 'date', 'after:taMulai'],
        ]);

        DB::transaction(function () {
            TahunAjaran::where('status', 'aktif')->where('nama', '!=', trim($this->taNama))->update(['status' => 'arsip']);
            TahunAjaran::updateOrCreate(
                ['nama' => trim($this->taNama)],
                [
                    'status' => 'aktif',
                    'tanggal_mulai' => $this->taMulai,
                    'tanggal_selesai' => $this->taSelesai,
                ]
            );
        });

        AuditLog::log('setup_update', 'tahun_ajarans', null, "Mengaktifkan Tahun Ajaran awal: {$this->taNama}", Auth::id());
        session()->flash('success', "Tahun ajaran aktif {$this->taNama} berhasil disimpan.");
        $this->goToStep(3);
    }

    public function quickAddKelas(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'newKelasNama' => ['required', 'string', 'max:100'],
            'newKelasTingkat' => ['required', 'string', 'max:30', \Illuminate\Validation\Rule::in(Kelas::allowedLevels())],
            'newKelasKapasitas' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $ta = TahunAjaran::active();
        if (!$ta) {
            $this->addError('newKelasNama', 'Buat Tahun Ajaran aktif terlebih dahulu pada langkah 2.');
            return;
        }

        Kelas::firstOrCreate(
            [
                'nama_kelas' => trim($this->newKelasNama),
                'tahun_ajaran_id' => $ta->id,
            ],
            [
                'tingkat' => $this->newKelasTingkat,
                'kapasitas' => $this->newKelasKapasitas,
                'status' => 'aktif',
                'tahun_ajaran' => $ta->nama,
            ]
        );

        $this->newKelasNama = '';
        session()->flash('success', 'Kelas baru berhasil ditambahkan.');
    }

    public function seedInitialClassesABCD(): void
    {
        $this->authorizeAdmin();

        $ta = TahunAjaran::active();
        if (!$ta) {
            $this->addError('newKelasNama', 'Buat Tahun Ajaran aktif terlebih dahulu pada langkah 2.');
            return;
        }

        $defaults = [
            ['nama_kelas' => 'Kelas A', 'tingkat' => 'TK-A', 'kapasitas' => 20],
            ['nama_kelas' => 'Kelas B', 'tingkat' => 'TK-A', 'kapasitas' => 20],
            ['nama_kelas' => 'Kelas C', 'tingkat' => 'TK-B', 'kapasitas' => 20],
            ['nama_kelas' => 'Kelas D', 'tingkat' => 'TK-B', 'kapasitas' => 20],
        ];

        $created = 0;
        foreach ($defaults as $item) {
            $kelas = Kelas::firstOrCreate(
                [
                    'nama_kelas' => $item['nama_kelas'],
                    'tahun_ajaran_id' => $ta->id,
                ],
                [
                    'tingkat' => $item['tingkat'],
                    'kapasitas' => $item['kapasitas'],
                    'status' => 'aktif',
                    'tahun_ajaran' => $ta->nama,
                ]
            );
            if ($kelas->wasRecentlyCreated) {
                $created++;
            }
        }

        session()->flash(
            'success',
            $created > 0
                ? "{$created} rombel awal (Kelas A–D) berhasil ditambahkan."
                : 'Seluruh rombel Kelas A, B, C, dan D sudah tersedia pada tahun ajaran aktif.'
        );
    }

    public function quickAssignWali(): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'assignKelasId' => ['required', 'integer', 'exists:kelas,id'],
            'assignGuruId' => ['required', 'integer', 'exists:gurus,id'],
        ]);

        $guru = Guru::findOrFail($this->assignGuruId);
        $kelas = Kelas::findOrFail($this->assignKelasId);
        $taId = $kelas->tahun_ajaran_id ?? TahunAjaran::active()?->id;

        if (!$taId) {
            $this->addError('assignKelasId', 'Tahun ajaran aktif tidak ditemukan.');
            return;
        }

        app(\App\Services\GuruManagementService::class)->assignWaliKelas(
            $guru,
            $kelas->id,
            $taId,
            'Penugasan wali kelas melalui Setup Awal Sekolah',
            Auth::user()
        );

        session()->flash('success', "{$guru->nama_lengkap} ditugaskan sebagai Wali Kelas {$kelas->nama_kelas}.");
    }

    public function completeSetup(): void
    {
        $this->authorizeAdmin();

        SchoolSetting::setValue('initial_setup_completed', '1', 'setup', Auth::id());
        SchoolSetting::setValue('initial_setup_completed_at', now()->toIso8601String(), 'setup', Auth::id());

        AuditLog::log('setup_completed', 'school_settings', null, 'Menyelesaikan Setup Awal Sekolah TKIT Al-Kautsar', Auth::id());
        session()->flash('success', 'Alhamdulillah! Pengaturan awal sekolah selesai disimpan. Sistem siap digunakan untuk operasional.');
    }

    private function authorizeAdmin(): void
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Akses Terbatas untuk Administrator.');
        }
    }

    public function render()
    {
        $activeTa = TahunAjaran::active();
        $guruAktifCount = Guru::where('is_active', true)->where('status', 'aktif')->count();
        $kelasStats = Kelas::where('status', 'aktif')
            ->selectRaw('COUNT(*) as total_aktif, SUM(CASE WHEN wali_kelas_id IS NOT NULL THEN 1 ELSE 0 END) as with_wali')
            ->first();
        $kelasAktifCount = (int) ($kelasStats->total_aktif ?? 0);
        $kelasWithWaliCount = (int) ($kelasStats->with_wali ?? 0);
        $siswaCount = Siswa::count();
        $kegiatanCount = Kegiatan::count();
        $identityConfigured = trim((string) SchoolSetting::getValue('school_name', '')) !== ''
            && trim((string) SchoolSetting::getValue('school_address', '')) !== '';
        $setupCompleted = SchoolSetting::getValue('initial_setup_completed', '0') === '1';

        $dbConnected = true;
        $activeDbName = (string) config('database.connections.' . config('database.default') . '.database');
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $dbConnected = false;
        }

        $steps = [
            1 => ['title' => 'Identitas Sekolah', 'done' => $identityConfigured, 'required' => true],
            2 => ['title' => 'Tahun Ajaran Aktif', 'done' => $activeTa !== null, 'required' => true],
            3 => ['title' => 'Tambah / Import Guru', 'done' => $guruAktifCount > 0, 'required' => false],
            4 => ['title' => 'Tambah Kelas / Rombel', 'done' => $kelasAktifCount > 0, 'required' => false],
            5 => ['title' => 'Tentukan Wali Kelas', 'done' => $kelasWithWaliCount > 0, 'required' => false],
            6 => ['title' => 'Siswa & Wali Murid', 'done' => $siswaCount > 0, 'required' => false],
            7 => ['title' => 'Kegiatan & Pelajaran', 'done' => $kegiatanCount > 0, 'required' => false],
            8 => ['title' => 'Verifikasi Sistem', 'done' => $dbConnected && config('database.default') === 'mysql', 'required' => true],
            9 => ['title' => 'Selesaikan Setup', 'done' => $setupCompleted, 'required' => false],
        ];

        $completedStepsCount = collect($steps)->filter(fn ($s) => $s['done'])->count();
        $progressPercent = (int) round(($completedStepsCount / count($steps)) * 100);

        return view('livewire.setup.initial-setup', [
            'steps' => $steps,
            'progressPercent' => $progressPercent,
            'completedStepsCount' => $completedStepsCount,
            'activeTa' => $activeTa,
            'guruAktifCount' => $guruAktifCount,
            'kelasAktifCount' => $kelasAktifCount,
            'kelasWithWaliCount' => $kelasWithWaliCount,
            'siswaCount' => $siswaCount,
            'kegiatanCount' => $kegiatanCount,
            'setupCompleted' => $setupCompleted,
            'dbConnected' => $dbConnected,
            'activeDbName' => $activeDbName,
            'gurusAktif' => Guru::where('is_active', true)->where('status', 'aktif')->orderBy('nama_lengkap')->get(),
            'kelasList' => Kelas::with(['waliKelas', 'tahunAjaran'])->orderBy('nama_kelas')->get(),
        ]);
    }
}

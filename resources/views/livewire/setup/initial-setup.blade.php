<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-emerald-100 text-emerald-800 border border-emerald-200">
                Setup Awal Sekolah (Administrator)
            </span>
            <h1 class="text-2xl font-extrabold text-slate-800 mt-1">Panduan Konfigurasi Awal TKIT Al-Kautsar</h1>
            <p class="text-xs text-slate-500">Progres dihitung otomatis dari kondisi database MySQL aktual dan dapat dilanjutkan kapan saja.</p>
        </div>

        <div class="text-right">
            <p class="text-xs font-bold text-emerald-700">{{ $completedStepsCount }} dari {{ count($steps) }} tahapan terpenuhi ({{ $progressPercent }}%)</p>
            <progress value="{{ $progressPercent }}" max="100" class="w-48 h-2.5 rounded-full mt-1"></progress>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800 text-xs font-semibold space-y-1">
            @foreach ($errors->all() as $err)
                <p wire:key="setup-err-{{ $loop->index }}">• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <!-- Step Navigator -->
    <nav aria-label="Tahapan Setup Awal Sekolah" class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-9 gap-2">
        @foreach($steps as $num => $st)
            <button type="button"
                    wire:key="setup-step-{{ $num }}"
                    wire:click="goToStep({{ $num }})"
                    wire:loading.attr="disabled"
                    @if($currentStep === $num) aria-current="step" @endif
                    class="p-2.5 rounded-xl border text-left transition cursor-pointer {{ $currentStep === $num ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm' : ($st['done'] ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50') }}">
                <div class="flex items-center justify-between text-[10px] font-extrabold">
                    <span>{{ $num }}</span>
                    <span>{{ $st['done'] ? '✓' : ($st['required'] ? '•' : '○') }}</span>
                </div>
                <p class="text-[11px] font-bold mt-1 line-clamp-2">{{ $st['title'] }}</p>
            </button>
        @endforeach
    </nav>

    <!-- Active Step Panel (Inactive steps omitted from DOM so keyboard Tab order stays clean) -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        @if($currentStep === 1)
            <h2 class="text-lg font-extrabold text-slate-800 mb-4" tabindex="-1">1. Lengkapi Identitas Sekolah</h2>
            <form wire:submit="saveIdentity" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div>
                    <label for="setupSchoolName" class="block font-bold text-slate-700 mb-1">Nama Sekolah *</label>
                    <input id="setupSchoolName" type="text" wire:model="schoolName" required class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label for="setupFoundation" class="block font-bold text-slate-700 mb-1">Nama Yayasan</label>
                    <input id="setupFoundation" type="text" wire:model="schoolFoundation" class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label for="setupEmail" class="block font-bold text-slate-700 mb-1">Email Resmi Sekolah</label>
                    <input id="setupEmail" type="email" wire:model="schoolEmail" class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label for="setupPhone" class="block font-bold text-slate-700 mb-1">Nomor Telepon</label>
                    <input id="setupPhone" type="text" wire:model="schoolPhone" class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label for="setupPrincipal" class="block font-bold text-slate-700 mb-1">Nama Kepala Sekolah</label>
                    <input id="setupPrincipal" type="text" wire:model="principalName" class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label for="setupAddress" class="block font-bold text-slate-700 mb-1">Alamat Sekolah *</label>
                    <input id="setupAddress" type="text" wire:model="schoolAddress" required class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveIdentity" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer disabled:opacity-50">
                        Simpan &amp; Lanjut ke Tahun Ajaran →
                    </button>
                </div>
            </form>
        @elseif($currentStep === 2)
            <h2 class="text-lg font-extrabold text-slate-800 mb-4" tabindex="-1">2. Buat / Pastikan Tahun Ajaran Aktif</h2>
            <form wire:submit="saveTahunAjaran" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div>
                    <label for="setupTaNama" class="block font-bold text-slate-700 mb-1">Nama Tahun Ajaran *</label>
                    <input id="setupTaNama" type="text" wire:model="taNama" required placeholder="2026/2027" class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label for="setupTaMulai" class="block font-bold text-slate-700 mb-1">Tanggal Mulai *</label>
                    <input id="setupTaMulai" type="date" wire:model="taMulai" required class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <label for="setupTaSelesai" class="block font-bold text-slate-700 mb-1">Tanggal Selesai *</label>
                    <input id="setupTaSelesai" type="date" wire:model="taSelesai" required class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div class="md:col-span-3 flex justify-between pt-2">
                    <button type="button" wire:click="goToStep(1)" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold">← Sebelumnya</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveTahunAjaran" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-bold cursor-pointer disabled:opacity-50">Simpan &amp; Lanjut →</button>
                </div>
            </form>
        @elseif($currentStep === 3)
            <h2 class="text-lg font-extrabold text-slate-800 mb-3" tabindex="-1">3. Tambahkan atau Import Tenaga Pendidik</h2>
            <p class="text-xs text-slate-600 mb-4">Saat ini tercatat <strong>{{ $guruAktifCount }} Guru aktif</strong> di MySQL.</p>
            <div class="flex flex-wrap gap-3 mb-6">
                <a href="{{ route('gurus.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">+ Tambah Guru Baru</a>
                <a href="{{ route('gurus.import') }}" class="px-4 py-2.5 rounded-xl bg-white border border-emerald-200 text-emerald-700 text-xs font-bold">Import Guru dari Excel</a>
                <a href="{{ route('gurus.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Lihat Daftar Guru</a>
            </div>
            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(2)" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold disabled:opacity-50">← Sebelumnya</button>
                <button type="button" wire:click="goToStep(4)" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold disabled:opacity-50">Lanjut ke Kelas →</button>
            </div>
        @elseif($currentStep === 4)
            <h2 class="text-lg font-extrabold text-slate-800 mb-3" tabindex="-1">4. Tambahkan Kelas / Rombel</h2>
            <p class="text-xs text-slate-600 mb-4">Tercatat <strong>{{ $kelasAktifCount }} kelas aktif</strong> di database.</p>
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <button type="button"
                        wire:click="seedInitialClassesABCD"
                        wire:loading.attr="disabled"
                        class="px-4 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold hover:bg-emerald-100 cursor-pointer disabled:opacity-50">
                    ✨ Buat Cepat Kelas A, B, C, D
                </button>
                <a href="{{ route('kelas.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200">Buka Manajemen Kelas</a>
            </div>
            <form wire:submit="quickAddKelas" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-xs mb-6">
                <div>
                    <label for="setupKlsNama" class="block font-bold text-slate-700 mb-1">Nama Kelas</label>
                    <input id="setupKlsNama" type="text" wire:model="newKelasNama" placeholder="Contoh: Kelas A / TK-A Ar-Rahman" required class="w-full rounded-xl border border-slate-300 p-2.5">
                    @error('newKelasNama') <p class="text-[11px] text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="setupKlsTingkat" class="block font-bold text-slate-700 mb-1">Tingkat</label>
                    <select id="setupKlsTingkat" wire:model="newKelasTingkat" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        <option value="KB">Kelompok Bermain</option>
                        <option value="TK-A">TK-A</option>
                        <option value="TK-B">TK-B</option>
                        <option value="Umum">Umum</option>
                    </select>
                </div>
                <div>
                    <label for="setupKlsKap" class="block font-bold text-slate-700 mb-1">Kapasitas</label>
                    <input id="setupKlsKap" type="number" wire:model="newKelasKapasitas" min="1" max="60" class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="quickAddKelas" class="py-2.5 px-4 rounded-xl bg-emerald-600 text-white font-bold cursor-pointer disabled:opacity-50">+ Tambah Kelas</button>
            </form>
            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(3)" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold disabled:opacity-50">← Sebelumnya</button>
                <button type="button" wire:click="goToStep(5)" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold disabled:opacity-50">Lanjut ke Wali Kelas →</button>
            </div>
        @elseif($currentStep === 5)
            <h2 class="text-lg font-extrabold text-slate-800 mb-3" tabindex="-1">5. Tentukan Wali Kelas</h2>
            <p class="text-xs text-slate-600 mb-4">Saat ini <strong>{{ $kelasWithWaliCount }} kelas</strong> sudah memiliki Wali Kelas.</p>
            <form wire:submit="quickAssignWali" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end text-xs mb-6">
                <div>
                    <label for="setupAssignKelas" class="block font-bold text-slate-700 mb-1">Pilih Kelas</label>
                    <select id="setupAssignKelas" wire:model="assignKelasId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($kelasList as $kls)
                            <option wire:key="setup-kelas-{{ $kls->id }}" value="{{ $kls->id }}">{{ $kls->nama_kelas }} ({{ $kls->waliKelas?->nama_lengkap ?? 'Belum ada wali' }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="setupAssignGuru" class="block font-bold text-slate-700 mb-1">Pilih Wali Kelas</label>
                    <select id="setupAssignGuru" wire:model="assignGuruId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        <option value="">-- Pilih Guru Aktif --</option>
                        @foreach($gurusAktif as $g)
                            <option wire:key="setup-guru-{{ $g->id }}" value="{{ $g->id }}">{{ $g->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="quickAssignWali" class="py-2.5 px-4 rounded-xl bg-emerald-600 text-white font-bold cursor-pointer disabled:opacity-50">Tetapkan Wali Kelas</button>
            </form>
            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(4)" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold disabled:opacity-50">← Sebelumnya</button>
                <button type="button" wire:click="goToStep(6)" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold disabled:opacity-50">Lanjut ke Siswa →</button>
            </div>
        @elseif($currentStep === 6)
            <h2 class="text-lg font-extrabold text-slate-800 mb-3" tabindex="-1">6. Tambahkan Data Siswa &amp; Wali Murid</h2>
            <p class="text-xs text-slate-600 mb-4">Tercatat <strong>{{ $siswaCount }} peserta didik</strong> saat ini. Anda dapat menambah siswa kapan saja tanpa memblokir operasional.</p>
            <div class="flex flex-wrap gap-3 mb-6">
                <a href="{{ route('siswa.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">+ Tambah Siswa</a>
                <a href="{{ route('siswa.import') }}" class="px-4 py-2.5 rounded-xl bg-teal-600 text-white text-xs font-bold">📥 Import Excel Siswa</a>
                <a href="{{ route('siswa.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Kelola Data Siswa</a>
                <a href="{{ route('wali-management.index') }}" class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">👨‍👩‍👧 Kelola Akun Wali Murid</a>
            </div>
            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(5)" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold disabled:opacity-50">← Sebelumnya</button>
                <button type="button" wire:click="goToStep(7)" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold disabled:opacity-50">Lanjut ke Kegiatan →</button>
            </div>
        @elseif($currentStep === 7)
            <h2 class="text-lg font-extrabold text-slate-800 mb-3" tabindex="-1">7. Atur Kegiatan &amp; Pelajaran</h2>
            <p class="text-xs text-slate-600 mb-4">Tercatat <strong>{{ $kegiatanCount }} kegiatan pembelajaran</strong> aktif.</p>
            <div class="flex flex-wrap gap-3 mb-6">
                <a href="{{ route('kegiatan.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">+ Tambah Kegiatan / Pelajaran</a>
                <a href="{{ route('kegiatan.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Lihat Daftar Kegiatan</a>
            </div>
            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(6)" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold disabled:opacity-50">← Sebelumnya</button>
                <button type="button" wire:click="goToStep(8)" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold disabled:opacity-50">Verifikasi Sistem →</button>
            </div>
        @elseif($currentStep === 8)
            <h2 class="text-lg font-extrabold text-slate-800 mb-3" tabindex="-1">8. Verifikasi Konfigurasi Sistem</h2>
            <div class="space-y-2 text-xs mb-6">
                <p class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between"><span>Driver Database Aktif:</span> <strong class="text-emerald-700">{{ config('database.default') }} ({{ $dbConnected ? 'Terhubung' : 'Gagal' }} — {{ $activeDbName }})</strong></p>
                <p class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between"><span>Mailer Aktif:</span> <strong>{{ config('mail.default') }}</strong></p>
                <p class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between"><span>Status Gemini AI:</span> <strong>{{ config('services.gemini.key') ? 'Terkonfigurasi' : 'Mode Fallback Aman' }}</strong></p>
            </div>
            <div class="flex justify-between">
                <button type="button" wire:click="goToStep(7)" wire:loading.attr="disabled" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold disabled:opacity-50">← Sebelumnya</button>
                <button type="button" wire:click="goToStep(9)" wire:loading.attr="disabled" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold disabled:opacity-50">Lanjut ke Penyelesaian →</button>
            </div>
        @else
            <h2 class="text-lg font-extrabold text-slate-800 mb-3" tabindex="-1">9. Selesaikan Pengaturan Awal Sekolah</h2>
            <p class="text-xs text-slate-600 mb-5 leading-relaxed">
                Status saat ini: <strong>{{ $setupCompleted ? 'Pengaturan Awal Selesai' : 'Siap Diselesaikan' }}</strong>.
                Menekan tombol di bawah menandai panduan setup awal telah selesai tanpa menghapus atau mengubah data operasional mana pun. Anda tetap dapat kembali membuka halaman ini kapan saja.
            </p>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" wire:click="goToStep(8)" wire:loading.attr="disabled" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold disabled:opacity-50">← Sebelumnya</button>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="completeSetup" wire:loading.attr="disabled" wire:target="completeSetup" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-md cursor-pointer disabled:opacity-50">
                        ✓ Tandai Pengaturan Awal Selesai
                    </button>
                    <a href="{{ route('dashboard') }}" class="px-4 py-2.5 rounded-xl bg-slate-800 text-white text-xs font-bold">Ke Dashboard</a>
                </div>
            </div>
        @endif
    </div>
</div>

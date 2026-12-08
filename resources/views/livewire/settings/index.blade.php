<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Konfigurasi Sistem
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">Eksklusif Administrator</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Pengaturan Sekolah & Status Email (SMTP)</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola identitas cetak rapor serta verifikasi konektivitas transport email server secara jujur dan aman tanpa membuka rahasia `.env`.</p>
        </div>
    </div>

    @if(session('success'))
        <div role="status" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-xs">
            <span>{{ session('success') }}</span>
            <span class="text-lg">✓</span>
        </div>
    @endif

    <!-- Card 1: Identitas Sekolah & Parameter Cetak Rapor -->
    <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs">
        <div class="flex items-center gap-3 pb-4 border-b border-slate-100 mb-5">
            <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                🏫
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-800">Identitas Satuan Pendidikan & Parameter Rapor</h2>
                <p class="text-xs text-slate-500">Digunakan sebagai kop dan tanda tangan resmi pada pencetakan Rapor & Laporan Sekolah</p>
            </div>
        </div>

        <form wire:submit="saveSchoolIdentity" class="space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label for="schoolName" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Nama Satuan Pendidikan <span class="text-rose-500">*</span></label>
                    <input id="schoolName" type="text" wire:model="schoolName" required class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500">
                    @error('schoolName') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="schoolNpsn" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">NPSN Sekolah</label>
                    <input id="schoolNpsn" type="text" wire:model="schoolNpsn" placeholder="Contoh: 69912345" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500">
                    @error('schoolNpsn') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="schoolCity" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Kota/Kabupaten Terbit Rapor <span class="text-rose-500">*</span></label>
                    <input id="schoolCity" type="text" wire:model="schoolCity" required class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500">
                    @error('schoolCity') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="principalName" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Nama Kepala Sekolah</label>
                    <input id="principalName" type="text" wire:model="principalName" placeholder="Nama lengkap beserta gelar" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500">
                    @error('principalName') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="principalNip" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">NIP / NIY Kepala Sekolah</label>
                    <input id="principalNip" type="text" wire:model="principalNip" placeholder="Kosongkan jika belum ada" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500">
                    @error('principalNip') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="activeSemester" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Semester Default Aktif</label>
                    <select id="activeSemester" wire:model="activeSemester" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="1">Semester 1 (Ganjil)</option>
                        <option value="2">Semester 2 (Genap)</option>
                    </select>
                    @error('activeSemester') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="schoolAddress" class="block font-bold text-slate-600 uppercase text-[10px] mb-1">Alamat Lengkap Sekolah</label>
                <textarea id="schoolAddress" rows="2" wire:model="schoolAddress" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                @error('schoolAddress') <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="saveSchoolIdentity"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition cursor-pointer disabled:opacity-50">
                    <span wire:loading.remove wire:target="saveSchoolIdentity">Simpan Identitas Sekolah</span>
                    <span wire:loading wire:target="saveSchoolIdentity">Menyimpan...</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Card 2: Konfigurasi Email & Diagnostik SMTP Real -->
    <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100 mb-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center font-bold text-lg">
                    ✉️
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-800">Status Konfigurasi Pengiriman Email (Read-Only)</h2>
                    <p class="text-xs text-slate-500">Parameter dibaca langsung dari konfigurasi server; kata sandi SMTP tidak pernah ditampilkan ke antarmuka</p>
                </div>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider {{ in_array(strtolower($mailMailer), ['log', 'array'], true) ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                Driver Aktif: {{ strtoupper($mailMailer) }}
            </span>
        </div>

        @if($testStatus !== '')
            @php
                $alertClass = match ($testLevel) {
                    'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                    'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                    'error' => 'bg-rose-50 border-rose-200 text-rose-900',
                    default => 'bg-sky-50 border-sky-200 text-sky-900',
                };
            @endphp
            <div role="alert" class="mb-5 p-4 rounded-2xl border text-xs font-semibold {{ $alertClass }}">
                {{ $testStatus }}
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
            <div>
                <label for="roMailer" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Mailer Default</label>
                <input id="roMailer" type="text" readonly value="{{ $mailMailer }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 px-3 font-mono">
            </div>

            <div>
                <label for="roHost" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">SMTP Host</label>
                <input id="roHost" type="text" readonly value="{{ $mailHost !== '' ? $mailHost : '(belum diset)' }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 px-3 font-mono">
            </div>

            <div>
                <label for="roPort" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">SMTP Port & Enkripsi</label>
                <input id="roPort" type="text" readonly value="{{ $mailPort }} ({{ $mailEncryption }})" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 px-3 font-mono">
            </div>

            <div>
                <label for="roUser" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Username SMTP (Disamarkan)</label>
                <input id="roUser" type="text" readonly value="{{ $mailUsernameMasked }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 px-3 font-mono">
            </div>

            <div>
                <label for="roPass" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Status Password SMTP</label>
                <input id="roPass" type="text" readonly value="{{ $hasSmtpPassword ? 'Tersimpan di Server (Terlindungi)' : 'Belum Dikonfigurasi' }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 px-3 font-semibold">
            </div>

            <div>
                <label for="roFrom" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Alamat Pengirim (From)</label>
                <input id="roFrom" type="text" readonly value="{{ $mailFromName }} <{{ $mailFromAddress !== '' ? $mailFromAddress : 'belum-diset' }}>" class="w-full rounded-xl border-slate-200 bg-slate-50 text-slate-700 py-2 px-3 font-mono">
            </div>
        </div>

        <div class="pt-5 mt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <span class="text-[11px] text-slate-500">Kredensial rahasia SMTP hanya boleh diubah melalui berkas `.env` pada panel DirectAdmin HostData, bukan dari browser.</span>
            <button type="button"
                    wire:click="testConnection"
                    wire:loading.attr="disabled"
                    wire:target="testConnection"
                    class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs shadow-xs transition cursor-pointer disabled:opacity-50 shrink-0">
                <span wire:loading.remove wire:target="testConnection">Uji Handshake Transport Email</span>
                <span wire:loading wire:target="testConnection">Memeriksa Handshake...</span>
            </button>
        </div>
    </div>
</div>

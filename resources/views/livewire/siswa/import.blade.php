<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/70">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-800">Import Data Santri &amp; Kontak Wali (Excel)</h1>
            <p class="text-xs text-slate-500 mt-0.5">Unggah data Santri secara massal dengan validasi NIK 16 digit, NISN 10 digit, tanggal lahir, dan preview sebelum disimpan ke MySQL</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('siswa.template') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                ⬇ Download Template Excel (.xlsx)
            </a>
            <a href="{{ route('siswa.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                ← Kembali
            </a>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if ($errorMessage !== '')
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-800 text-xs font-bold">
            ⚠️ {{ $errorMessage }}
        </div>
    @endif

    @if ($importSummary)
        <div class="rounded-2xl border border-emerald-300 bg-emerald-50 p-5 text-xs space-y-2">
            <h2 class="text-sm font-extrabold text-emerald-900">Import Santri Selesai</h2>
            <p><strong>{{ $importSummary['created'] }}</strong> data santri baru berhasil disimpan ke MySQL secara atomik.</p>
            @if(($importSummary['auto_linked'] ?? 0) > 0)
                <p><strong>{{ $importSummary['auto_linked'] }}</strong> santri tertaut otomatis ke akun wali murid terverifikasi dengan email wali yang cocok.</p>
            @endif
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
        <div class="text-xs text-slate-600 space-y-1">
            <p class="font-bold text-slate-800">Struktur Kolom Resmi Template:</p>
            <p class="font-mono text-[11px] bg-slate-50 p-2.5 rounded-xl border border-slate-200 overflow-x-auto">
                NIS | NISN | Nama Lengkap | Jenis Kelamin | NIK | Tempat Lahir | Tanggal Lahir | Kelas | Nama Ayah | Nama Ibu | Email Wali | No HP Orang Tua | Alamat
            </p>
            <p class="text-[11px] text-slate-500">
                * Kolom Kelas opsional: jika dikosongkan, santri akan masuk sebagai <strong>Belum Ditempatkan</strong> agar dapat ditugaskan massal oleh Admin nanti. Email Wali digunakan sebagai kontak terpercaya untuk aktivasi otomatis saat orang tua mendaftar mandiri.
            </p>
        </div>

        <form wire:submit="previewUpload" class="space-y-4">
            <div>
                <label for="siswaExcelUpload" class="block text-xs font-bold text-slate-700 mb-2">Pilih File (.xlsx atau .csv, maksimal 5 MB)</label>
                <input id="siswaExcelUpload" type="file" wire:model="file" accept=".xlsx,.csv" class="block w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                @error('file') <span class="text-xs text-rose-600 font-semibold">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" wire:loading.attr="disabled" wire:target="previewUpload,file" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition cursor-pointer disabled:opacity-50">
                    🔍 Preview &amp; Validasi Data
                </button>
                @if($previewResult)
                    <button type="button" wire:click="resetUpload" wire:loading.attr="disabled" wire:target="resetUpload" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition disabled:opacity-50">
                        Ulangi Upload
                    </button>
                @endif
            </div>
        </form>
    </div>

    @if ($previewResult)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Preview Hasil Validasi Santri</h2>
                    <p class="text-xs text-slate-500">
                        Valid: <strong class="text-emerald-700">{{ count($previewResult['valid_rows']) }} baris</strong> •
                        Tidak Valid / Duplikat: <strong class="text-rose-700">{{ count($previewResult['invalid_rows']) }} baris</strong>
                    </p>
                </div>

                @if(empty($previewResult['invalid_rows']) && !empty($previewResult['valid_rows']))
                    <button type="button" wire:click="confirmImport" wire:loading.attr="disabled" wire:target="confirmImport" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer disabled:opacity-50">
                        ✓ Konfirmasi &amp; Import ({{ count($previewResult['valid_rows']) }} Santri)
                    </button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase">
                        <tr>
                            <th class="py-3 px-4">Baris</th>
                            <th class="py-3 px-4">NIS</th>
                            <th class="py-3 px-4">Nama Lengkap</th>
                            <th class="py-3 px-4">L/P</th>
                            <th class="py-3 px-4">NIK</th>
                            <th class="py-3 px-4">Kelas</th>
                            <th class="py-3 px-4">Email Wali</th>
                            <th class="py-3 px-4">Status Validasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($previewResult['all_rows'] as $row)
                            <tr wire:key="siswa-import-row-{{ $row['row_number'] }}" class="{{ $row['is_valid'] ? 'bg-white' : 'bg-rose-50/70' }}">
                                <td class="py-3 px-4 font-mono text-slate-500">{{ $row['row_number'] }}</td>
                                <td class="py-3 px-4 font-mono text-slate-700">{{ $row['nis'] ?: '-' }}</td>
                                <td class="py-3 px-4 font-bold text-slate-800">{{ $row['nama_lengkap'] ?: '-' }}</td>
                                <td class="py-3 px-4">{{ $row['jenis_kelamin'] ?: '-' }}</td>
                                <td class="py-3 px-4 font-mono">{{ $row['nik'] ?? '-' }}</td>
                                <td class="py-3 px-4">{{ $row['kelas'] ?? 'Belum Ditempatkan' }}</td>
                                <td class="py-3 px-4">{{ $row['email_wali'] ?? '-' }}</td>
                                <td class="py-3 px-4">
                                    @if($row['is_valid'])
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Valid</span>
                                    @else
                                        <ul class="text-rose-700 text-[11px] font-semibold list-disc pl-4 space-y-0.5">
                                            @foreach($row['errors'] as $err)
                                                <li wire:key="siswa-import-err-{{ $row['row_number'] }}-{{ $loop->index }}">{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

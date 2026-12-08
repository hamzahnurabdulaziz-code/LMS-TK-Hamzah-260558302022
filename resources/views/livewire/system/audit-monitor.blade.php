<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    Keamanan & Keandalan
                </span>
                <span class="text-xs text-slate-400">•</span>
                <span class="text-xs font-medium text-slate-500">Mode Baca Aman (Read-Only)</span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Jejak Audit Aktivitas & Status Backup</h1>
            <p class="text-xs text-slate-500 mt-0.5">Pantau riwayat perubahan data kritis serta status pencadangan database terjadwal tanpa membuka akses restore destruktif dari web.</p>
        </div>
    </div>

    <!-- Ringkasan Riwayat Backup Database -->
    <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-800">Riwayat Pencadangan Database (`backup_logs`)</h2>
                <p class="text-xs text-slate-500">Hanya menampilkan nama berkas (basename) dan ukuran; path server internal dan unduhan SQL mentah tidak diekspos ke publik.</p>
            </div>
            <span class="text-[11px] font-mono text-slate-500 bg-slate-100 px-3 py-1 rounded-full">CLI: php artisan app:backup-db</span>
        </div>

        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Tabel riwayat backup database">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 text-left">Waktu Mulai</th>
                        <th scope="col" class="px-4 py-2.5 text-left">Jenis</th>
                        <th scope="col" class="px-4 py-2.5 text-left">Nama Berkas</th>
                        <th scope="col" class="px-4 py-2.5 text-right">Ukuran</th>
                        <th scope="col" class="px-4 py-2.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($backupLogs as $bLog)
                        <tr>
                            <td class="px-4 py-2.5 whitespace-nowrap text-slate-700 font-medium">
                                {{ ($bLog->started_at ?? $bLog->created_at)?->format('d M Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 py-2.5 uppercase font-bold text-slate-600 text-[11px]">{{ $bLog->jenis }}</td>
                            <td class="px-4 py-2.5 font-mono text-slate-700">{{ $bLog->file_name ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-slate-600">{{ $bLog->formatted_size }}</td>
                            <td class="px-4 py-2.5 text-center">
                                @php
                                    $bBadge = match (strtolower((string) $bLog->status)) {
                                        'success', 'completed', 'berhasil' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'failed', 'gagal' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-amber-50 text-amber-700 border-amber-200',
                                    };
                                @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase {{ $bBadge }}">
                                    {{ $bLog->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-500">
                                Belum ada catatan eksekusi backup database terjadwal pada server ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Filter & Tabel Audit Log -->
    <div class="rounded-3xl bg-white border border-slate-200/90 p-6 shadow-xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            <div class="sm:col-span-2">
                <label for="auditSearch" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Cari Keterangan / Pengguna</label>
                <input id="auditSearch" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari aktivitas, email, atau keterangan..." class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
            </div>

            <div>
                <label for="auditFilterAksi" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Filter Aksi</label>
                <select id="auditFilterAksi" wire:model.live="filterAksi" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                    <option value="">Semua Aksi</option>
                    @foreach($availableActions as $act)
                        <option value="{{ $act }}">{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="auditFilterTabel" class="block font-bold text-slate-500 uppercase text-[10px] mb-1">Filter Modul/Tabel</label>
                <select id="auditFilterTabel" wire:model.live="filterTabel" class="w-full rounded-xl border-slate-200 text-slate-800 py-2 px-3">
                    <option value="">Semua Modul</option>
                    @foreach($availableTables as $tbl)
                        <option value="{{ $tbl }}">{{ $tbl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-2xl" tabindex="0" role="region" aria-label="Tabel jejak audit sistem">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left">Waktu</th>
                        <th scope="col" class="px-4 py-3 text-left">Pelaku</th>
                        <th scope="col" class="px-4 py-3 text-left">Aksi & Modul</th>
                        <th scope="col" class="px-4 py-3 text-left">Keterangan Aktivitas</th>
                        <th scope="col" class="px-4 py-3 text-right">Alamat IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($auditLogs as $log)
                        <tr wire:key="audit-row-{{ $log->id }}" class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600 font-mono text-[11px]">
                                {{ $log->created_at?->format('d M Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($log->user)
                                    <div class="font-bold text-slate-800">{{ $log->user->name }}</div>
                                    <div class="text-[10px] text-slate-500 uppercase">{{ $log->user->role }}</div>
                                @else
                                    <span class="text-slate-400 italic">Sistem / Tamu</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono font-bold text-[10px]">{{ $log->aksi }}</span>
                                @if($log->nama_tabel)
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $log->nama_tabel }}{{ $log->record_id ? ' #' . $log->record_id : '' }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700 max-w-md">{{ $log->keterangan ?: '-' }}</td>
                            <td class="px-4 py-3 text-right font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $log->ip_address ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                Tidak ada catatan jejak audit yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($auditLogs->hasPages())
            <div class="pt-2">
                {{ $auditLogs->links() }}
            </div>
        @endif
    </div>
</div>

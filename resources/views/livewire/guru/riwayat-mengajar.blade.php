<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/70">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-800">Riwayat Mengajar &amp; Penugasan Wali Kelas</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ $guru->nama_lengkap }} ({{ $guru->jabatan }})</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('gurus.show', $guru) }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-bold">Profil Guru</a>
            <a href="{{ route('gurus.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">← Daftar Guru</a>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 text-xs font-bold">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($canManage)
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Tambah / Perbarui Penugasan Wali Kelas Tahun Ajaran</h2>
            <form wire:submit="assignKelas" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end text-xs">
                <div>
                    <label for="riwayatTaSelect" class="block font-bold text-slate-700 mb-1">Tahun Ajaran</label>
                    <select id="riwayatTaSelect" wire:model="tahunAjaranId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        @foreach($tahunAjaranOptions as $ta)
                            <option wire:key="riwayat-guru-ta-{{ $ta->id }}" value="{{ $ta->id }}">{{ $ta->nama }} ({{ ucfirst($ta->status) }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="riwayatKelasSelect" class="block font-bold text-slate-700 mb-1">Kelas</label>
                    <select id="riwayatKelasSelect" wire:model="kelasId" class="w-full rounded-xl border border-slate-300 p-2.5 bg-white">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($kelasOptions as $kls)
                            <option wire:key="riwayat-guru-kelas-{{ $kls->id }}" value="{{ $kls->id }}">{{ $kls->nama_kelas }} ({{ $kls->tahunAjaran?->nama ?? $kls->tahun_ajaran }})</option>
                        @endforeach
                    </select>
                    @error('kelasId') <span class="text-rose-600 font-semibold">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="riwayatCatatan" class="block font-bold text-slate-700 mb-1">Catatan</label>
                    <input id="riwayatCatatan" type="text" wire:model="catatan" placeholder="Opsional..." class="w-full rounded-xl border border-slate-300 p-2.5">
                </div>
                <div>
                    <button type="submit" wire:loading.attr="disabled" wire:target="assignKelas" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer disabled:opacity-50">
                        Simpan Penugasan
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase">
                    <tr>
                        <th class="py-3.5 px-4">Tahun Ajaran</th>
                        <th class="py-3.5 px-4">Kelas</th>
                        <th class="py-3.5 px-4">Jabatan / Peran</th>
                        <th class="py-3.5 px-4">Periode</th>
                        <th class="py-3.5 px-4">Status</th>
                        @if($canManage)<th class="py-3.5 px-4 text-right">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($riwayats as $rw)
                        <tr wire:key="riwayat-mengajar-{{ $rw->id }}">
                            <td class="py-3.5 px-4 font-bold text-slate-800">{{ $rw->tahun_ajaran }}</td>
                            <td class="py-3.5 px-4 font-semibold text-emerald-700">{{ $rw->nama_kelas }}</td>
                            <td class="py-3.5 px-4">{{ $rw->jabatan }}</td>
                            <td class="py-3.5 px-4 text-slate-500">
                                {{ $rw->tanggal_mulai?->format('d M Y') ?? '-' }}
                                s/d
                                {{ $rw->tanggal_selesai?->format('d M Y') ?? 'Sekarang' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $rw->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($rw->status) }}
                                </span>
                            </td>
                            @if($canManage)
                                <td class="py-3.5 px-4 text-right">
                                    @if($rw->status === 'aktif')
                                        <button type="button" wire:click="markCompleted({{ $rw->id }})" wire:loading.attr="disabled" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold cursor-pointer disabled:opacity-50">
                                            Tandai Selesai
                                        </button>
                                    @else
                                        <span class="text-slate-400">Tersimpan</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="py-8 text-center text-slate-400">Belum ada catatan riwayat penugasan mengajar untuk pendidik ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

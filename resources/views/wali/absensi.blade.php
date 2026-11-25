<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                    Portal Wali Santri
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-800 tracking-tight mt-0.5">
                    Riwayat Presensi Kehadiran Ananda
                </h2>
                <p class="text-xs text-slate-500">Pemantauan kehadiran harian santri di sekolah (Hadir, Sakit, Izin, Alpha)</p>
            </div>

            <!-- Tombol Pengajuan Izin/Sakit -->
            @if($selectedAnak)
                <div class="flex items-center gap-2">
                    <a href="{{ route('wali.surat-izin') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 text-white text-xs font-bold shadow-md hover:from-purple-700 hover:to-indigo-700 transition">
                        <span>✨</span>
                        <span>Surat Izin AI</span>
                    </a>
                    <button type="button"
                            onclick="document.getElementById('modalIzin').classList.remove('hidden')"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 text-white text-xs font-bold shadow-md hover:from-emerald-700 hover:to-teal-800 transition">
                        <span>📝</span>
                        <span>Kirim Cepat</span>
                    </button>
                </div>
            @endif
        </div>
    </x-slot>

    <livewire:wali.absensi :selectedAnakId="request('id')" />
</x-app-layout>

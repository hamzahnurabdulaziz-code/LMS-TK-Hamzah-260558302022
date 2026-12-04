<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Observasi Perkembangan Santri - TKIT Al-Kautsar</title>
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        @php($fallbackCss = glob(public_path('build/assets/app-*.css'))[0] ?? null)
        @if($fallbackCss)
            <link rel="stylesheet" href="{{ asset('build/assets/' . basename($fallbackCss)) }}">
        @endif
    @endif
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            @page { margin: 1.5cm; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 p-4 sm:p-8 font-sans">

    <!-- Top Action Bar -->
    <div class="max-w-4xl mx-auto mb-6 no-print flex items-center justify-between">
        <a href="{{ route('laporan.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition">
            ← Kembali ke Menu Laporan
        </a>
        <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md transition flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            <span>Cetak Dokumen (Print / PDF)</span>
        </button>
    </div>

    <!-- DOCUMENT SHEET -->
    <div class="max-w-4xl mx-auto bg-white p-8 sm:p-12 rounded-3xl shadow-lg border border-slate-200 print:shadow-none print:border-none print:p-0">
        
        <!-- KOP SURAT RESMI -->
        <div class="text-center pb-4 border-b-2 border-slate-900 mb-6">
            <h3 class="text-xs font-bold uppercase tracking-widest text-slate-600">{{ \App\Models\SchoolSetting::getValue('school_foundation', config('school.yayasan')) }}</h3>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-wide mt-0.5">{{ \App\Models\SchoolSetting::getValue('school_name', config('school.nama_lengkap', config('school.nama'))) }}</h1>
            <p class="text-xs text-slate-600 mt-1">
                {{ \App\Models\SchoolSetting::getValue('school_address', config('school.alamat')) }} | Telp: {{ \App\Models\SchoolSetting::getValue('school_phone', config('school.telepon')) }} | Email: {{ \App\Models\SchoolSetting::getValue('school_email', config('school.email')) }}
            </p>
        </div>

        <div class="text-center mb-6">
            <h2 class="text-base font-extrabold text-slate-900 uppercase underline decoration-2 underline-offset-4">
                LEMBAR REKAPITULASI CAPAIAN PERKEMBANGAN SANTRI
            </h2>
            <p class="text-xs text-slate-500 mt-1">
                {{ \Carbon\Carbon::now()->month >= 7 ? 'Semester 1 (Ganjil)' : 'Semester 2 (Genap)' }} • Tahun Ajaran {{ \App\Models\TahunAjaran::active()?->nama ?? config('school.tahun_ajaran_default', '2026/2027') }} • Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}
            </p>
        </div>

        <div class="space-y-4">
            @forelse($perkembangans as $idx => $p)
                <div class="p-4 rounded-xl border border-slate-300 break-inside-avoid">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-200 mb-2">
                        <div>
                            <span class="font-bold text-slate-900 text-sm">{{ $p->siswa?->nama_lengkap ?? 'Santri' }}</span>
                            <span class="text-slate-500 text-xs">({{ $p->siswa?->kelasModel?->nama_kelas ?? ($p->siswa?->kelas ?? '-') }} • NIS: {{ $p->siswa?->nis ?? '-' }})</span>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-2 py-0.5 rounded font-bold text-[11px] bg-slate-100 border border-slate-300">
                                {{ $p->aspek_perkembangan }}
                            </span>
                            <span class="text-slate-500 text-[11px] block">{{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d M Y') }}</span>
                        </div>
                    </div>

                    <div class="text-xs text-slate-700 leading-relaxed mb-2">
                        <p class="font-bold text-slate-600 text-[11px]">Hasil Observasi Guru:</p>
                        <p class="mt-0.5">{{ $p->catatan }}</p>
                    </div>

                    @if($p->rekomendasi)
                        <div class="text-xs bg-slate-50 p-2.5 rounded border border-slate-200 text-slate-800">
                            <p class="font-bold text-[11px] text-emerald-800">Rekomendasi untuk Orang Tua:</p>
                            <p class="mt-0.5">{{ $p->rekomendasi }}</p>
                        </div>
                    @endif

                    <div class="mt-2 text-[10px] text-slate-400 text-right">
                        Guru Pengamat: {{ $p->guru?->nama_lengkap ?? 'Ustadzah Pembimbing' }}
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400 text-xs">Belum ada data observasi.</div>
            @endforelse
        </div>

        <!-- TANDA TANGAN -->
        <div class="mt-12 pt-6 flex justify-between text-xs text-slate-700">
            <div>
                <p>Mengetahui,</p>
                <p class="font-bold">Guru / Wali Kelas</p>
                <div class="h-16"></div>
                <p class="font-bold underline">( ............................................ )</p>
            </div>
            <div class="text-right">
                <p>{{ \App\Models\SchoolSetting::getValue('school_city', config('school.kota', 'Bekasi')) }}, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                <p class="font-bold">Kepala Sekolah {{ \App\Models\SchoolSetting::getValue('school_name', config('school.nama')) }}</p>
                <div class="h-16"></div>
                <p class="font-bold underline">{{ \App\Models\SchoolSetting::getValue('principal_name', \App\Models\SchoolSetting::getValue('school_principal', config('school.kepala_sekolah'))) }}</p>
                <p class="text-[11px] text-slate-500">NIP. {{ \App\Models\SchoolSetting::getValue('principal_nip', config('school.nip_kepala_sekolah')) }}</p>
            </div>
        </div>

    </div>

</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Data Tenaga Pendidik - TKIT Al-Kautsar</title>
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

    <!-- Top Action Bar for User -->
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
        
        <!-- KOP SURAT RESMI TKIT AL-KAUTSAR -->
        <div class="text-center pb-4 border-b-2 border-slate-900 mb-6">
            <h3 class="text-xs font-bold uppercase tracking-widest text-slate-600">{{ \App\Models\SchoolSetting::getValue('school_foundation', config('school.yayasan')) }}</h3>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-wide mt-0.5">{{ \App\Models\SchoolSetting::getValue('school_name', config('school.nama_lengkap', config('school.nama'))) }}</h1>
            <p class="text-xs text-slate-600 mt-1">
                {{ \App\Models\SchoolSetting::getValue('school_address', config('school.alamat')) }} | Telp: {{ \App\Models\SchoolSetting::getValue('school_phone', config('school.telepon')) }} | Email: {{ \App\Models\SchoolSetting::getValue('school_email', config('school.email')) }}
            </p>
        </div>

        <div class="text-center mb-6">
            <h2 class="text-base font-extrabold text-slate-900 uppercase underline decoration-2 underline-offset-4">
                REKAPITULASI DATA TENAGA PENDIDIK (GURU)
            </h2>
            <p class="text-xs text-slate-500 mt-1">Tahun Ajaran {{ \App\Models\TahunAjaran::active()?->nama ?? config('school.tahun_ajaran_default', '2026/2027') }} • Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
        </div>

        <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border border-slate-300">
            <thead class="bg-slate-100 uppercase text-[10px] font-bold text-slate-700">
                <tr>
                    <th class="border border-slate-300 p-2 text-center w-8">No</th>
                    <th class="border border-slate-300 p-2">NIP</th>
                    <th class="border border-slate-300 p-2">Nama Lengkap & Gelar</th>
                    <th class="border border-slate-300 p-2 text-center">L/P</th>
                    <th class="border border-slate-300 p-2">Jabatan / Amanah</th>
                    <th class="border border-slate-300 p-2">No. Telepon / WA</th>
                    <th class="border border-slate-300 p-2">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($gurus as $idx => $g)
                    <tr class="hover:bg-slate-50">
                        <td class="border border-slate-300 p-2 text-center">{{ $idx + 1 }}</td>
                        <td class="border border-slate-300 p-2 font-mono">{{ $g->nip ?? '-' }}</td>
                        <td class="border border-slate-300 p-2 font-bold">{{ $g->nama_lengkap }}</td>
                        <td class="border border-slate-300 p-2 text-center">{{ $g->jenis_kelamin }}</td>
                        <td class="border border-slate-300 p-2">{{ $g->jabatan }}</td>
                        <td class="border border-slate-300 p-2">{{ $g->no_telepon ?? ($g->no_hp ?? '-') }}</td>
                        <td class="border border-slate-300 p-2 text-center font-semibold {{ $g->isActive() ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $g->isActive() ? 'Aktif' : ($g->isArchived() ? 'Diarsipkan' : 'Tidak Aktif') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        <!-- TANDA TANGAN KEPALA SEKOLAH -->
        <div class="mt-12 pt-6 flex justify-between text-xs text-slate-700">
            <div>
                <p>Mengetahui,</p>
                <p class="font-bold">Pengawas Yayasan</p>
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

<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 Halaman Tidak Ditemukan - {{ config('app.name', 'TKIT Al-Kautsar') }}</title>
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="h-full flex items-center justify-center p-6 font-sans text-slate-800">
    <main class="max-w-md w-full bg-white rounded-3xl border border-slate-200 shadow-lg p-8 text-center space-y-5">
        <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center text-2xl font-extrabold">
            404
        </div>
        <div class="space-y-2">
            <h1 class="text-xl font-extrabold text-slate-900">Halaman Tidak Ditemukan</h1>
            <p class="text-xs text-slate-500 leading-relaxed">
                Maaf, alamat halaman yang Anda tuju tidak tersedia atau telah dipindahkan pada Sistem Informasi TKIT Al-Kautsar.
            </p>
        </div>
        <div class="pt-2">
            <a href="{{ url('/') }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition">
                Kembali ke Beranda Sistem
            </a>
        </div>
    </main>
</body>
</html>

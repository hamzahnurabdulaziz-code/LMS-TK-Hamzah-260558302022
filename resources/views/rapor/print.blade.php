<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor Santri - {{ $siswa->nama_lengkap }} ({{ $rapor->kelas?->nama_kelas }})</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm;
        }
        .signature-table, .note-box {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
            font-size: 12pt;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header h1 {
            margin: 0;
            font-size: 16pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #064e3b;
        }
        .header h2 {
            margin: 4px 0 0 0;
            font-size: 14pt;
            font-weight: bold;
        }
        .header p {
            margin: 2px 0 0 0;
            font-size: 9pt;
            color: #475569;
        }
        .info-table {
            width: 100%;
            margin-bottom: 16px;
            font-size: 11pt;
        }
        .info-table td {
            padding: 3px 0;
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 10.5pt;
        }
        .content-table th, .content-table td {
            border: 1px solid #334155;
            padding: 6px 8px;
        }
        .content-table th {
            background-color: #f1f5f9;
            text-align: center;
            font-weight: bold;
        }
        .category-header {
            background-color: #e2e8f0;
            font-weight: bold;
        }
        .attendance-box {
            width: 50%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 10.5pt;
        }
        .attendance-box th, .attendance-box td {
            border: 1px solid #334155;
            padding: 4px 8px;
            text-align: center;
        }
        .note-box {
            border: 1px solid #334155;
            padding: 8px 12px;
            margin-bottom: 20px;
            min-height: 60px;
            font-size: 10.5pt;
        }
        .signature-table {
            width: 100%;
            margin-top: 30px;
            text-align: center;
            font-size: 11pt;
        }
        .signature-table td {
            vertical-align: top;
            width: 33.33%;
            padding-bottom: 60px;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button type="button" onclick="window.print()" style="padding: 8px 16px; background-color: #059669; color: white; border: none; border-radius: 8px; font-weight: bold; cursor: pointer;">
            🖨️ Cetak Dokumen / Simpan PDF
        </button>
    </div>

    <!-- KOP SURAT RESMI -->
    <div class="header">
        <h1>{{ \App\Models\SchoolSetting::getValue('school_foundation', config('school.yayasan')) }}</h1>
        <h2>{{ \App\Models\SchoolSetting::getValue('school_name', config('school.nama_lengkap', config('school.nama'))) }}</h2>
        <p>Izin Operasional No: {{ \App\Models\SchoolSetting::getValue('school_permit', '421.1/045-Disdik/2018') }} | NSS: {{ \App\Models\SchoolSetting::getValue('school_nss', config('school.nss', '-')) }} | NPSN: {{ \App\Models\SchoolSetting::getValue('school_npsn', config('school.npsn', '-')) }}</p>
        <p>Alamat: {{ \App\Models\SchoolSetting::getValue('school_address', config('school.alamat')) }} | Telp: {{ \App\Models\SchoolSetting::getValue('school_phone', config('school.telepon')) }} | Email: {{ \App\Models\SchoolSetting::getValue('school_email', config('school.email')) }}</p>
    </div>

    <div style="text-align: center; margin-bottom: 16px;">
        <h3 style="margin: 0; text-transform: uppercase; text-decoration: underline; font-size: 13pt;">
            LAPORAN HASIL PERKEMBANGAN SANTRI (RAPOR)
        </h3>
        <p style="margin: 2px 0 0 0; font-size: 10.5pt;">Tahun Ajaran {{ $rapor->tahunAjaran?->nama }} - Semester {{ $rapor->semester == '1' ? 'I (Ganjil)' : 'II (Genap)' }}</p>
    </div>

    <!-- DATA SANTRI -->
    <table class="info-table">
        <tr>
            <td style="width: 18%;">Nama Santri</td>
            <td style="width: 2%;">:</td>
            <td style="width: 45%; font-weight: bold;">{{ $siswa->nama_lengkap }}</td>
            <td style="width: 18%;">Kelas / Rombel</td>
            <td style="width: 2%;">:</td>
            <td style="width: 15%; font-weight: bold;">{{ $rapor->kelas?->nama_kelas }}</td>
        </tr>
        <tr>
            <td>Nomor Induk (NIS)</td>
            <td>:</td>
            <td>{{ $siswa->nis ?? '-' }}</td>
            <td>Wali Kelas</td>
            <td>:</td>
            <td>{{ $rapor->kelas?->waliKelas?->nama_lengkap ?? '-' }}</td>
        </tr>
        <tr>
            <td>Tanggal Lahir</td>
            <td>:</td>
            <td>{{ $siswa->tanggal_lahir ? $siswa->tanggal_lahir->translatedFormat('d F Y') : '-' }}</td>
            <td>Fase / Usia</td>
            <td>:</td>
            <td>Fase Pondasi (4 - 6 Tahun)</td>
        </tr>
    </table>

    <!-- MATRIKS CAPAIAN PERKEMBANGAN -->
    <table class="content-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 45%;">Aspek Perkembangan & Kegiatan Pembelajaran</th>
                <th style="width: 15%;">Capaian</th>
                <th style="width: 35%;">Catatan Observasi Guru</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($kategoriHasil as $katNama => $items)
                <tr class="category-header">
                    <td colspan="4">{{ $katNama }}</td>
                </tr>
                @foreach($items as $it)
                    <tr>
                        <td style="text-align: center;">{{ $no++ }}</td>
                        <td>
                            <strong>{{ $it['nama'] }}</strong>
                            @if(!empty($it['indikator']))
                                <br><small style="color: #475569;">Indikator: {{ $it['indikator'] }}</small>
                            @endif
                        </td>
                        <td style="text-align: center; font-weight: bold;">
                            {{ $it['capaian'] }}
                        </td>
                        <td>{{ $it['catatan'] }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    <div style="font-size: 9pt; margin-bottom: 12px; color: #475569;">
        <strong>Keterangan Skala:</strong> 
        BB: Belum Berkembang | MB: Mulai Berkembang | BSH: Berkembang Sesuai Harapan | BSB: Berkembang Sangat Baik
    </div>

    <!-- REKAP PRESENSI -->
    <div style="margin-top: 10px;">
        <strong style="font-size: 11pt;">Rekapitulasi Kehadiran (Presensi):</strong>
        <table class="attendance-box" style="margin-top: 4px;">
            <tr style="background-color: #f8fafc;">
                <th>Hadir</th>
                <th>Sakit</th>
                <th>Izin</th>
                <th>Alpha</th>
            </tr>
            <tr>
                <td style="font-weight: bold;">{{ $rapor->total_hadir }} Hari</td>
                <td>{{ $rapor->total_sakit }} Hari</td>
                <td>{{ $rapor->total_izin }} Hari</td>
                <td>{{ $rapor->total_alpa }} Hari</td>
            </tr>
        </table>
    </div>

    <!-- NARASI CAPAIAN & REKOMENDASI -->
    @if($rapor->narasi_capaian)
    <div style="margin-top: 10px;">
        <strong style="font-size: 11pt;">Catatan Perkembangan & Narasi Capaian Pembelajaran:</strong>
        <div class="note-box" style="margin-top: 4px; white-space: pre-line;">{{ $rapor->narasi_capaian }}</div>
    </div>
    @endif

    @if($rapor->rekomendasi)
    <div style="margin-top: 10px;">
        <strong style="font-size: 11pt;">Rekomendasi Pembelajaran Lanjutan:</strong>
        <div class="note-box" style="margin-top: 4px; white-space: pre-line;">{{ $rapor->rekomendasi }}</div>
    </div>
    @endif

    <!-- CATATAN WALI KELAS -->
    <div style="margin-top: 10px;">
        <strong style="font-size: 11pt;">Catatan & Motivasi Pendidik:</strong>
        <div class="note-box" style="margin-top: 4px;">
            {{ $rapor->catatan_wali_kelas ?: 'Alhamdulillah, ananda menunjukkan semangat belajar yang sangat baik selama semester ini. Semoga terus istiqomah dalam ibadah dan ceria bersama teman-teman.' }}
        </div>
    </div>

    <!-- TANDA TANGAN -->
    <table class="signature-table">
        <tr>
            <td>
                Mengetahui,<br>
                Orang Tua / Wali Santri<br><br><br><br>
                ( ......................................... )
            </td>
            <td>
                {{ \App\Models\SchoolSetting::getValue('school_city', config('school.kota', 'Bekasi')) }}, {{ $rapor->tanggal_terbit ? $rapor->tanggal_terbit->translatedFormat('d F Y') : now()->translatedFormat('d F Y') }}<br>
                Wali Kelas<br><br><br><br>
                <strong>{{ $rapor->kelas?->waliKelas?->nama_lengkap ?? 'Ustadzah Wali Kelas' }}</strong>
            </td>
            <td>
                Menyetujui,<br>
                Kepala Sekolah {{ \App\Models\SchoolSetting::getValue('school_name', config('school.nama')) }}<br><br><br><br>
                <strong>{{ \App\Models\SchoolSetting::getValue('principal_name', \App\Models\SchoolSetting::getValue('school_principal', config('school.kepala_sekolah'))) }}</strong><br>
                <small>NIP. {{ \App\Models\SchoolSetting::getValue('principal_nip', config('school.nip_kepala_sekolah')) }}</small>
            </td>
        </tr>
    </table>

</body>
</html>

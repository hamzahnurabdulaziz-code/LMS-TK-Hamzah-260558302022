<?php

namespace App\Livewire\Actions;

use App\Models\Siswa;
use App\Models\Absensi;
use App\Models\Notifikasi;
use App\Models\Guru;
use App\Models\RaporSiswa;
use App\Models\Kegiatan;
use App\Models\PenilaianSiswa;
use App\Services\GeminiAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class WaliMuridAction
{
    public function kirimIzin(Request $request)
    {
        $user = Auth::user();
        $wali = $user?->wali;
        if (!$wali) {
            return redirect()->back()->with('error', 'Profil wali santri tidak ditemukan.');
        }

        $validated = $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'tanggal' => 'required|date',
            'status_hadir' => 'required|in:izin,sakit',
            'keterangan' => 'required|string|max:500',
        ]);

        $isLinked = $wali->siswas()->where('siswas.id', $validated['siswa_id'])->exists();
        if (!$isLinked) {
            abort(403, 'Data santri tidak terhubung dengan akun Anda.');
        }

        $siswa = Siswa::with('kelasModel.waliKelas')->findOrFail($validated['siswa_id']);
        $tglParsed = Carbon::parse($validated['tanggal'])->toDateString();
        if (RaporSiswa::isDateLockedByPublishedRapor($siswa->id, $tglParsed)) {
            return redirect()->back()->with('error', 'Tanggal presensi sudah terkunci pada Rapor resmi yang telah diterbitkan. Hubungi wali kelas untuk koreksi resmi.');
        }

        $tglFormatted = Carbon::parse($validated['tanggal'])->translatedFormat('l, d F Y');
        $label = $validated['status_hadir'] === 'izin' ? 'Izin' : 'Sakit';

        $aiService = app(GeminiAiService::class);
        $aiResult = $aiService->prosesSuratIzin(
            $siswa->nama_lengkap,
            $validated['status_hadir'],
            $validated['keterangan'],
            $validated['tanggal']
        );

        $catatanResmi = $aiResult['catatan_resmi'] ?? ("{$label}: " . trim($validated['keterangan']) . " (Pemberitahuan Wali Santri).");
        $pesanGuru = $aiResult['pesan_ke_guru'] ?? "Wali santri mengabarkan surat {$label} untuk ananda {$siswa->nama_lengkap} pada {$tglFormatted}. Keterangan: " . trim($validated['keterangan']);
        $balasanWali = $aiResult['balasan_ke_wali'] ?? "Jazakumullahu khairan. Pemberitahuan {$label} ananda {$siswa->nama_lengkap} telah diterima dan tercatat di buku presensi sekolah.";

        try {
            app(\App\Services\SuratIzinService::class)->submitLeave(
                $siswa,
                $user,
                $wali->id,
                $tglParsed,
                $validated['status_hadir'],
                $catatanResmi,
                $pesanGuru,
                $balasanWali
            );
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "Alhamdulillah, surat {$label} ananda {$siswa->nama_lengkap} berhasil dikirim dan langsung tercatat pada presensi kelas. Pendidik/Guru telah menerima pemberitahuan di sistem.");
    }

    public function raporDetail(RaporSiswa $rapor)
    {
        $user = Auth::user();
        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran']);
        $isParent = $rapor->siswa && $rapor->siswa->walis->contains('user_id', $user->id);
        if (!$rapor->isPublished() || (!$user->isAdmin() && !$isParent)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang melihat dokumen rapor ini.');
        }

        $siswa = $rapor->siswa;
        $this->hydrateSnapshotAttributes($rapor);

        $kategoriHasil = $this->buildWaliKategoriHasil($rapor, false);

        return view('rapor.show', compact('rapor', 'siswa', 'kategoriHasil'));
    }

    public function raporPrint(RaporSiswa $rapor)
    {
        $user = Auth::user();
        $rapor->load(['siswa.walis', 'kelas.waliKelas', 'tahunAjaran']);
        $isParent = $rapor->siswa && $rapor->siswa->walis->contains('user_id', $user->id);
        if (!$rapor->isPublished() || (!$user->isAdmin() && !$isParent)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang mencetak dokumen rapor ini.');
        }

        $siswa = $rapor->siswa;
        $this->hydrateSnapshotAttributes($rapor);

        $kategoriHasil = $this->buildWaliKategoriHasil($rapor, true);

        return view('rapor.print', compact('rapor', 'siswa', 'kategoriHasil'));
    }

    /**
     * Terapkan nilai imutabel dari data_snapshot ke objek rapor saat dibaca oleh Wali Murid.
     */
    private function hydrateSnapshotAttributes(RaporSiswa $rapor): void
    {
        $snapshot = $rapor->data_snapshot;
        if (!is_array($snapshot) || empty($snapshot)) {
            return;
        }

        if (array_key_exists('total_hadir', $snapshot)) {
            $rapor->total_hadir = (int) $snapshot['total_hadir'];
        }
        if (array_key_exists('total_sakit', $snapshot)) {
            $rapor->total_sakit = (int) $snapshot['total_sakit'];
        }
        if (array_key_exists('total_izin', $snapshot)) {
            $rapor->total_izin = (int) $snapshot['total_izin'];
        }
        if (array_key_exists('total_alpa', $snapshot)) {
            $rapor->total_alpa = (int) $snapshot['total_alpa'];
        }
        if (array_key_exists('catatan', $snapshot) && $snapshot['catatan'] !== null) {
            $rapor->catatan_wali_kelas = $snapshot['catatan'];
        }
        if (array_key_exists('narasi_capaian', $snapshot) && $snapshot['narasi_capaian'] !== null) {
            $rapor->narasi_capaian = $snapshot['narasi_capaian'];
        }
        if (array_key_exists('rekomendasi', $snapshot) && $snapshot['rekomendasi'] !== null) {
            $rapor->rekomendasi = $snapshot['rekomendasi'];
        }
    }

    /**
     * Susun matriks capaian dari data_snapshot imutabel (dengan fallback DB untuk data lama).
     */
    private function buildWaliKategoriHasil(RaporSiswa $rapor, bool $forPrint): array
    {
        $snapshot = $rapor->data_snapshot;
        if (is_array($snapshot) && !empty($snapshot['penilaian']) && is_array($snapshot['penilaian'])) {
            $kategoriHasil = [];
            foreach ($snapshot['penilaian'] as $item) {
                $katNama = $item['kategori'] ?? 'Kegiatan Umum';
                $namaKegiatan = $item['kegiatan'] ?? ($item['nama'] ?? 'Kegiatan Pembelajaran');
                $indikator = $item['indikator'] ?? null;
                $capaian = $item['skala'] ?? ($item['capaian'] ?? 'Belum Dinilai');
                $catatan = $item['catatan'] ?? '-';

                if ($forPrint) {
                    $kategoriHasil[$katNama][] = [
                        'nama' => $namaKegiatan,
                        'indikator' => $indikator,
                        'capaian' => $capaian,
                        'catatan' => $catatan,
                    ];
                } else {
                    $kategoriHasil[$katNama][] = [
                        'kegiatan' => (object) [
                            'nama_kegiatan' => $namaKegiatan,
                            'indikator_penilaian' => $indikator,
                        ],
                        'capaian' => $capaian,
                        'catatan' => $catatan,
                        'tanggal' => $item['tanggal'] ?? '-',
                    ];
                }
            }

            return $kategoriHasil;
        }

        $kegiatans = Kegiatan::with('kategori')
            ->where('kelas_id', $rapor->kelas_id)
            ->where('tahun_ajaran_id', $rapor->tahun_ajaran_id)
            ->whereIn('semester', RaporSiswa::semesterVariants($rapor->semester))
            ->where('status', 'aktif')
            ->get();

        $penilaians = PenilaianSiswa::where('siswa_id', $rapor->siswa_id)
            ->whereIn('kegiatan_id', $kegiatans->pluck('id'))
            ->where('status', 'final')
            ->orderByDesc('tanggal_penilaian')
            ->orderByDesc('id')
            ->get();

        $kategoriHasil = [];
        foreach ($kegiatans as $kegiatan) {
            $katNama = $kegiatan->kategori?->nama_kategori ?? 'Kegiatan Umum';
            $latestNilai = $penilaians->where('kegiatan_id', $kegiatan->id)->first();

            if ($forPrint) {
                $kategoriHasil[$katNama][] = [
                    'nama' => $kegiatan->nama_kegiatan,
                    'indikator' => $kegiatan->indikator_penilaian,
                    'capaian' => $latestNilai?->skala_capaian ?? 'Belum Dinilai',
                    'catatan' => $latestNilai?->catatan_guru ?? '-',
                ];
            } else {
                $kategoriHasil[$katNama][] = [
                    'kegiatan' => $kegiatan,
                    'capaian' => $latestNilai?->skala_capaian ?? 'Belum Dinilai',
                    'catatan' => $latestNilai?->catatan_guru ?? '-',
                    'tanggal' => $latestNilai?->tanggal_penilaian?->translatedFormat('d M Y') ?? '-',
                ];
            }
        }

        return $kategoriHasil;
    }

    public function markAsRead($id)
    {
        $user = Auth::user();
        if ($user) {
            $notif = Notifikasi::ownedBy($user)->where('id', $id)->first();
            if ($notif) {
                $notif->update(['dibaca_pada' => now()]);
                Notifikasi::flushUserHeaderCache((int) $user->id);
            }
        }

        if (request()->wantsJson()) {
            return response()->json(['status' => 'success']);
        }

        return back()->with('success', 'Notifikasi telah ditandai sudah dibaca.');
    }

    public function markAllRead()
    {
        $user = Auth::user();
        if ($user) {
            Notifikasi::ownedBy($user)
                ->whereNull('dibaca_pada')
                ->update(['dibaca_pada' => now()]);
            Notifikasi::flushUserHeaderCache((int) $user->id);
        }

        if (request()->wantsJson()) {
            return response()->json(['status' => 'success']);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    public function destroyNotifikasi(int $id)
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $notif = Notifikasi::ownedBy($user)->where('id', $id)->first();
        if (!$notif) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus notifikasi ini.');
        }

        $notif->delete();
        Notifikasi::flushUserHeaderCache((int) $user->id);
        AuditLog::log('delete_notifikasi', 'notifikasis', $id, "Pengguna menghapus notifikasi ID {$id}", $user->id);

        if (request()->wantsJson()) {
            return response()->json(['status' => 'success']);
        }

        return back()->with('success', 'Notifikasi berhasil dihapus tanpa memengaruhi data akademik.');
    }

    public function clearAllNotifikasi()
    {
        $user = Auth::user();
        abort_unless($user !== null, 401);

        $deleted = Notifikasi::ownedBy($user)->delete();
        Notifikasi::flushUserHeaderCache((int) $user->id);
        AuditLog::log('clear_notifikasi', 'notifikasis', null, "Pengguna membersihkan {$deleted} notifikasi miliknya", $user->id);

        if (request()->wantsJson()) {
            return response()->json(['status' => 'success', 'deleted' => $deleted]);
        }

        return back()->with('success', 'Seluruh notifikasi Anda berhasil dibersihkan.');
    }
}

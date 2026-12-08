# RENCANA ROLLBACK TERSTRUKTUR (ROLLBACK PLAN)

Dokumen ini mendefinisikan titik kembali (*recovery point*) dan kriteria keputusan rollback untuk rilis remediasi audit mentor (`fix/mentor-audit-remediation` di atas baseline `64fbc24`).

| Lapisan | Recovery Point | Pemicu Rollback (RTO Target < 15 Menit) | Penanggung Jawab & Langkah Teknis |
|---|---|---|---|
| **Kode Aplikasi & Aset** | Backup HostData `7 Desember 2026` / Commit `64fbc24` (`backup/pre-mentor-remediation-64fbc24`) | HTTP 500 persisten pada modul inti, error Livewire `404/500`, atau build asset gagal dimuat | Restore file runtime dari backup `7 Des 2026` tanpa menimpa `.env` maupun `storage/`; jalankan `optimize:clear` + `config/route/view:cache` |
| **Skema Database** | Status migrasi pra-deploy (28 migrasi s.d. `2026_12_05_000001`) | Kegagalan query pada MariaDB HostData akibat kolom/index baru `2026_12_08_000001` | Jalankan `php artisan migrate:rollback --step=1 --force` (bersifat non-destruktif; tidak menyentuh data santri/guru/rapor) |
| **Data Operasional** | Dump pra-deploy HostData (`7 Des 2026` + backup wajib tepat sebelum deploy) | Kerusakan/anomali data massal setelah rilis | Masuk mode `php artisan down`, restore SQL pra-deploy lewat DirectAdmin MySQL Management, lalu `php artisan up` |

Lihat panduan langkah operasional lengkap pada [`docs/ROLLBACK_GUIDE.md`](ROLLBACK_GUIDE.md).

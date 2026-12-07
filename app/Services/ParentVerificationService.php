<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Notifikasi;
use App\Models\Siswa;
use App\Models\SiswaInvite;
use App\Models\User;
use App\Models\Wali;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ParentVerificationService
{
    public function registerWaliFromSubmission(array $data): User
    {
        $normalizedEmail = Str::lower(trim((string) ($data['email'] ?? '')));
        $rawKode = trim((string) ($data['kode_undangan'] ?? ''));

        if ($rawKode !== '') {
            return $this->registerWithInviteCode($data, $normalizedEmail, strtoupper($rawKode));
        }

        return $this->registerSelfService($data, $normalizedEmail);
    }

    public function autoActivateTrustedLinksForUser(User $user): int
    {
        if (!$user->isWaliMurid() || !$user->hasVerifiedEmail() || !$user->wali) {
            return 0;
        }

        $wali = $user->wali;
        $normalizedEmail = Str::lower(trim((string) $user->email));
        if ($normalizedEmail === '') {
            return 0;
        }

        $matchingSiswas = Siswa::where('status', 'aktif')
            ->whereNotNull('email_wali')
            ->whereRaw('LOWER(TRIM(email_wali)) = ?', [$normalizedEmail])
            ->get();

        if ($matchingSiswas->isEmpty()) {
            return 0;
        }

        $activatedCount = 0;

        DB::transaction(function () use ($wali, $user, $matchingSiswas, &$activatedCount) {
            $existingPivots = $wali->allSiswaLinks()
                ->whereIn('siswas.id', $matchingSiswas->pluck('id')->all())
                ->get()
                ->keyBy('id');

            foreach ($matchingSiswas as $siswa) {
                $existingPivot = $existingPivots->get($siswa->id)?->pivot;
                if ($existingPivot && in_array($existingPivot->status, ['terverifikasi', 'ditolak', 'dicabut'], true)) {
                    continue;
                }

                $hubungan = $existingPivot?->hubungan
                    ?? ($wali->catatan_pengajuan['hubungan'] ?? 'Orang Tua');

                $wali->allSiswaLinks()->syncWithoutDetaching([
                    $siswa->id => [
                        'hubungan' => $hubungan,
                        'status' => 'terverifikasi',
                        'verification_method' => 'trusted_email_match',
                        'verified_at' => now(),
                        'verified_by' => null,
                        'catatan_admin' => 'Aktivasi otomatis via kecocokan email wali terverifikasi',
                    ],
                ]);
                $activatedCount++;
            }

            if ($activatedCount > 0) {
                $notes = is_array($wali->catatan_pengajuan) ? $wali->catatan_pengajuan : [];
                $notes['has_pending_claim'] = false;

                $wali->update([
                    'verification_status' => 'terverifikasi',
                    'catatan_pengajuan' => $notes,
                ]);

                Notifikasi::create([
                    'user_id' => $user->id,
                    'wali_murid_id' => $wali->id,
                    'judul' => 'Tautan Santri Aktif Otomatis',
                    'isi' => "Alhamdulillah, {$activatedCount} data ananda dengan email wali {$user->email} telah terverifikasi secara otomatis dan kini dapat dipantau melalui Portal Wali.",
                    'dibaca_pada' => null,
                ]);

                AuditLog::log(
                    'wali_auto_verified',
                    'walis',
                    $wali->id,
                    "Aktivasi otomatis {$activatedCount} tautan santri via email wali terverifikasi {$user->email}",
                    $user->id
                );
            }
        });

        return $activatedCount;
    }

    public function requestAdditionalChildLink(User $user, array $claim): array
    {
        if (!$user->isWaliMurid() || !$user->wali) {
            abort(403, 'Hanya akun Wali Santri yang dapat mengajukan penautan anak.');
        }

        $wali = $user->wali;
        $childName = trim((string) ($claim['child_name'] ?? ''));
        $childIdentifier = trim((string) ($claim['child_identifier'] ?? ''));
        $childBirthDate = trim((string) ($claim['child_birth_date'] ?? ''));
        $hubungan = trim((string) ($claim['hubungan'] ?? 'Orang Tua'));

        $matchedSiswa = $this->findStrictMatchingSiswa($childName, $childIdentifier, $childBirthDate);

        if (
            $matchedSiswa
            && $user->hasVerifiedEmail()
            && $matchedSiswa->email_wali !== null
            && Str::lower(trim($matchedSiswa->email_wali)) === Str::lower(trim($user->email))
        ) {
            $existing = $wali->allSiswaLinks()->where('siswas.id', $matchedSiswa->id)->first();
            if ($existing && in_array($existing->pivot->status, ['ditolak', 'dicabut'], true)) {
                return [
                    'auto_activated' => false,
                    'message' => 'Permintaan penautan ananda telah dicatat dan sedang menunggu verifikasi Administrator sekolah.',
                ];
            }

            $wali->allSiswaLinks()->syncWithoutDetaching([
                $matchedSiswa->id => [
                    'hubungan' => $hubungan,
                    'status' => 'terverifikasi',
                    'verification_method' => 'trusted_email_match',
                    'verified_at' => now(),
                    'verified_by' => null,
                    'catatan_admin' => 'Penambahan anak terverifikasi otomatis via kecocokan email wali',
                ],
            ]);
            $notes = is_array($wali->catatan_pengajuan) ? $wali->catatan_pengajuan : [];
            $notes['has_pending_claim'] = false;

            $wali->update([
                'verification_status' => 'terverifikasi',
                'catatan_pengajuan' => $notes,
            ]);

            AuditLog::log(
                'wali_link_child_auto',
                'siswas',
                $matchedSiswa->id,
                "Wali {$user->email} menautkan anak tambahan {$matchedSiswa->nama_lengkap} via email wali terverifikasi",
                $user->id
            );

            return [
                'auto_activated' => true,
                'message' => "Alhamdulillah, data ananda {$matchedSiswa->nama_lengkap} berhasil ditautkan ke akun Anda.",
            ];
        }

        DB::transaction(function () use ($wali, $user, $matchedSiswa, $childName, $childIdentifier, $childBirthDate, $hubungan) {
            if ($matchedSiswa) {
                $already = $wali->allSiswaLinks()->where('siswas.id', $matchedSiswa->id)->first();
                if (!$already) {
                    $wali->allSiswaLinks()->attach($matchedSiswa->id, [
                        'hubungan' => $hubungan,
                        'status' => 'menunggu_verifikasi',
                        'verification_method' => 'parent_request_pending',
                        'verified_at' => null,
                    ]);
                }
            }

            $notes = is_array($wali->catatan_pengajuan) ? $wali->catatan_pengajuan : [];
            $additional = is_array($notes['additional_claims'] ?? null) ? $notes['additional_claims'] : [];
            $additional[] = [
                'child_name' => $childName,
                'child_identifier' => $childIdentifier,
                'child_birth_date' => $childBirthDate,
                'hubungan' => $hubungan,
                'submitted_at' => now()->toDateTimeString(),
            ];
            $notes['additional_claims'] = array_slice($additional, -10);
            $notes['has_pending_claim'] = true;

            $updateData = ['catatan_pengajuan' => $notes];
            if ($wali->siswas()->count() === 0 && $wali->verification_status !== 'terverifikasi') {
                $updateData['verification_status'] = 'menunggu_verifikasi';
            }
            $wali->update($updateData);

            $this->notifyAdminsOfPendingWali($user, $wali, $childName);

            AuditLog::log(
                'wali_link_child_requested',
                'walis',
                $wali->id,
                "Pengajuan penautan anak tambahan oleh wali {$user->email} (menunggu verifikasi admin)",
                $user->id
            );
        });

        return [
            'auto_activated' => false,
            'message' => 'Permintaan penautan ananda telah dicatat dan sedang menunggu verifikasi Administrator sekolah.',
        ];
    }

    public function linkAndVerifyByAdmin(
        Wali $wali,
        Siswa $siswa,
        string $hubungan,
        User $admin,
        ?string $catatan = null
    ): void {
        if (!$admin->isAdmin()) {
            abort(403, 'Hanya Administrator yang dapat memverifikasi relasi wali murid.');
        }

        DB::transaction(function () use ($wali, $siswa, $hubungan, $admin, $catatan) {
            $wali->allSiswaLinks()->syncWithoutDetaching([
                $siswa->id => [
                    'hubungan' => $hubungan,
                    'status' => 'terverifikasi',
                    'verification_method' => 'admin_manual_verified',
                    'verified_at' => now(),
                    'verified_by' => $admin->id,
                    'catatan_admin' => $catatan ?: 'Diverifikasi oleh Administrator sekolah',
                ],
            ]);

            $notes = is_array($wali->catatan_pengajuan) ? $wali->catatan_pengajuan : [];
            $notes['has_pending_claim'] = false;

            $wali->update([
                'verification_status' => 'terverifikasi',
                'catatan_pengajuan' => $notes,
            ]);

            if ($wali->user) {
                if ($wali->user->account_status !== 'active') {
                    $wali->user->update(['account_status' => 'active']);
                }

                Notifikasi::create([
                    'user_id' => $wali->user->id,
                    'wali_murid_id' => $wali->id,
                    'judul' => 'Verifikasi Tautan Santri Disetujui',
                    'isi' => "Akun Wali Anda kini terhubung secara resmi dengan ananda {$siswa->nama_lengkap} ({$hubungan}). Silakan pantau absensi, perkembangan, dan rapor di Portal Wali.",
                    'dibaca_pada' => null,
                ]);
            }

            AuditLog::log(
                'admin_verify_wali_link',
                'walis',
                $wali->id,
                "Admin memverifikasi relasi Wali {$wali->nama} -> Santri {$siswa->nama_lengkap} ({$hubungan})",
                $admin->id
            );
        });
    }

    public function rejectLinkByAdmin(Wali $wali, int $siswaId, User $admin, ?string $reason = null): void
    {
        if (!$admin->isAdmin()) {
            abort(403, 'Hanya Administrator yang dapat menolak verifikasi wali murid.');
        }

        DB::transaction(function () use ($wali, $siswaId, $admin, $reason) {
            $wali->allSiswaLinks()->updateExistingPivot($siswaId, [
                'status' => 'ditolak',
                'verification_method' => 'admin_rejected',
                'verified_at' => now(),
                'verified_by' => $admin->id,
                'catatan_admin' => $reason ?: 'Pengajuan tautan ditolak oleh Administrator sekolah',
            ]);

            $notes = is_array($wali->catatan_pengajuan) ? $wali->catatan_pengajuan : [];
            $notes['has_pending_claim'] = false;
            $updateWali = ['catatan_pengajuan' => $notes];
            if ($wali->siswas()->count() === 0 && $wali->pendingSiswaLinks()->count() === 0) {
                $updateWali['verification_status'] = 'ditolak';
            }
            $wali->update($updateWali);

            if ($wali->user) {
                Notifikasi::create([
                    'user_id' => $wali->user->id,
                    'wali_murid_id' => $wali->id,
                    'judul' => 'Pembaruan Status Verifikasi Wali Santri',
                    'isi' => 'Pengajuan tautan data santri belum dapat disetujui oleh pihak sekolah' . ($reason ? ": {$reason}." : '. Silakan hubungi TU TKIT Al-Kautsar.'),
                    'dibaca_pada' => null,
                ]);
            }

            AuditLog::log(
                'admin_reject_wali_link',
                'walis',
                $wali->id,
                "Admin menolak tautan Wali {$wali->nama} ke siswa ID {$siswaId}",
                $admin->id
            );
        });
    }

    public function revokeLinkByAdmin(Wali $wali, int $siswaId, User $admin, ?string $reason = null): void
    {
        if (!$admin->isAdmin()) {
            abort(403, 'Hanya Administrator yang dapat mencabut akses wali murid.');
        }

        DB::transaction(function () use ($wali, $siswaId, $admin, $reason) {
            $wali->allSiswaLinks()->updateExistingPivot($siswaId, [
                'status' => 'dicabut',
                'verification_method' => 'admin_revoked',
                'verified_at' => now(),
                'verified_by' => $admin->id,
                'catatan_admin' => $reason ?: 'Akses dicabut oleh Administrator sekolah',
            ]);

            if ($wali->user) {
                Notifikasi::create([
                    'user_id' => $wali->user->id,
                    'wali_murid_id' => $wali->id,
                    'judul' => 'Pencabutan Tautan Data Santri',
                    'isi' => 'Tautan akses Anda ke data santri terkait telah dicabut oleh Administrator sekolah.',
                    'dibaca_pada' => null,
                ]);
            }

            AuditLog::log(
                'admin_revoke_wali_link',
                'walis',
                $wali->id,
                "Admin mencabut akses Wali {$wali->nama} dari siswa ID {$siswaId}",
                $admin->id
            );
        });
    }

    private function registerWithInviteCode(array $data, string $normalizedEmail, string $plainCode): User
    {
        $tokenHash = hash('sha256', $plainCode);

        return DB::transaction(function () use ($data, $normalizedEmail, $tokenHash) {
            $invite = SiswaInvite::where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if (!$invite || !$invite->isUsable($normalizedEmail)) {
                throw ValidationException::withMessages([
                    'kode_undangan' => 'Kode undangan tidak valid, sudah digunakan, kedaluwarsa, atau tidak sesuai dengan alamat email yang didaftarkan.',
                ]);
            }

            $user = $this->createWaliUser($data, $normalizedEmail);

            $wali = Wali::create([
                'user_id' => $user->id,
                'nama' => trim((string) $data['name']),
                'no_hp' => trim((string) ($data['no_hp'] ?? '-')),
                'alamat' => $data['alamat'] ?? null,
                'verification_status' => 'terverifikasi',
            ]);

            $hubungan = $data['hubungan'] ?? $invite->hubungan ?? 'Orang Tua';
            $wali->allSiswaLinks()->syncWithoutDetaching([
                $invite->siswa_id => [
                    'hubungan' => $hubungan,
                    'status' => 'terverifikasi',
                    'verification_method' => 'invite_code',
                    'verified_at' => now(),
                    'verified_by' => $invite->created_by,
                    'catatan_admin' => 'Tertaut melalui kode undangan resmi sekolah',
                ],
            ]);

            $invite->update([
                'used_at' => now(),
                'used_by_user_id' => $user->id,
            ]);

            Notifikasi::create([
                'user_id' => $user->id,
                'wali_murid_id' => $wali->id,
                'judul' => 'Ahlan Wa Sahlan di Portal TKIT Al-Kautsar',
                'isi' => 'Selamat datang Bapak/Ibu ' . $user->name . '. Akun Anda telah terhubung secara aman melalui kode undangan sekolah.',
                'dibaca_pada' => null,
            ]);

            AuditLog::log(
                'register_wali',
                'users',
                $user->id,
                "Registrasi Wali Murid {$user->email} melalui kode undangan untuk siswa ID {$invite->siswa_id}",
                $user->id
            );

            return $user;
        });
    }

    private function registerSelfService(array $data, string $normalizedEmail): User
    {
        $childName = trim((string) ($data['child_name'] ?? ''));
        $childIdentifier = trim((string) ($data['child_identifier'] ?? ''));
        $childBirthDate = trim((string) ($data['child_birth_date'] ?? ''));
        $hubungan = trim((string) ($data['hubungan'] ?? 'Orang Tua'));

        return DB::transaction(function () use ($data, $normalizedEmail, $childName, $childIdentifier, $childBirthDate, $hubungan) {
            $user = $this->createWaliUser($data, $normalizedEmail);

            $candidateQuery = Siswa::where('status', 'aktif');
            $candidatesByEmail = (clone $candidateQuery)
                ->whereNotNull('email_wali')
                ->whereRaw('LOWER(TRIM(email_wali)) = ?', [$normalizedEmail])
                ->get();

            $strictMatch = $this->findStrictMatchingSiswa($childName, $childIdentifier, $childBirthDate);

            $candidateIds = $candidatesByEmail->pluck('id')
                ->when($strictMatch, fn ($col) => $col->push($strictMatch->id))
                ->unique()
                ->values()
                ->all();

            $wali = Wali::create([
                'user_id' => $user->id,
                'nama' => trim((string) $data['name']),
                'no_hp' => trim((string) ($data['no_hp'] ?? '-')),
                'alamat' => $data['alamat'] ?? null,
                'verification_status' => 'menunggu_verifikasi',
                'catatan_pengajuan' => [
                    'child_name' => $childName,
                    'child_identifier' => $childIdentifier,
                    'child_birth_date' => $childBirthDate,
                    'hubungan' => $hubungan,
                    'candidate_siswa_ids' => $candidateIds,
                    'submitted_at' => now()->toDateTimeString(),
                ],
            ]);

            // Semua kandidat masuk status 'menunggu_verifikasi' sampai email terverifikasi cocok atau disetujui Admin
            foreach ($candidateIds as $candidateId) {
                $wali->allSiswaLinks()->syncWithoutDetaching([
                    $candidateId => [
                        'hubungan' => $hubungan,
                        'status' => 'menunggu_verifikasi',
                        'verification_method' => 'self_service_pending',
                        'verified_at' => null,
                    ],
                ]);
            }

            Notifikasi::create([
                'user_id' => $user->id,
                'wali_murid_id' => $wali->id,
                'judul' => 'Pendaftaran Akun Wali Santri Diterima',
                'isi' => 'Pendaftaran akun Anda berhasil dicatat. Silakan klik tautan verifikasi pada email Anda; sistem akan mengaktifkan akses otomatis jika email sesuai data sekolah atau diteruskan untuk verifikasi Admin.',
                'dibaca_pada' => null,
            ]);

            $this->notifyAdminsOfPendingWali($user, $wali, $childName);

            AuditLog::log(
                'register_wali_self_service',
                'users',
                $user->id,
                "Registrasi mandiri Wali Murid {$user->email} (status awal menunggu verifikasi email/admin)",
                $user->id
            );

            return $user;
        });
    }

    private function createWaliUser(array $data, string $normalizedEmail): User
    {
        $user = new User([
            'name' => trim((string) $data['name']),
            'email' => $normalizedEmail,
            'password' => Hash::make((string) $data['password']),
            'account_status' => 'active',
        ]);
        $user->forceFill([
            'role' => 'wali_murid',
            'email_verified_at' => null,
        ])->save();

        return $user;
    }

    private function findStrictMatchingSiswa(string $childName, string $childIdentifier, string $childBirthDate): ?Siswa
    {
        if ($childName === '') {
            return null;
        }

        $normalizedName = Str::lower(trim($childName));

        if ($childIdentifier !== '') {
            $byId = Siswa::where('status', 'aktif')
                ->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [$normalizedName])
                ->where(function ($q) use ($childIdentifier) {
                    $q->where('nis', $childIdentifier)
                        ->orWhere('nisn', $childIdentifier)
                        ->orWhere('nik', $childIdentifier);
                })
                ->first();

            if ($byId) {
                return $byId;
            }
        }

        if ($childBirthDate !== '') {
            return Siswa::where('status', 'aktif')
                ->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [$normalizedName])
                ->whereDate('tanggal_lahir', $childBirthDate)
                ->first();
        }

        return null;
    }

    private function notifyAdminsOfPendingWali(User $waliUser, Wali $wali, string $childClaimName): void
    {
        $admins = User::where('role', 'admin')
            ->where('account_status', 'active')
            ->select(['id'])
            ->get();

        $claimSuffix = $childClaimName !== '' ? " (Pengajuan anak: {$childClaimName})" : '';

        foreach ($admins as $admin) {
            Notifikasi::create([
                'user_id' => $admin->id,
                'judul' => 'Verifikasi Wali Murid Baru Diperlukan',
                'isi' => "Wali Murid {$waliUser->name} ({$waliUser->email}) mengajukan pendaftaran/penautan{$claimSuffix}. Silakan tinjau pada menu Manajemen Wali Murid.",
                'dibaca_pada' => null,
            ]);
        }
    }
}

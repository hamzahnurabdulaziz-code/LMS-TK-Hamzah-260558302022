<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\GuruInvitation;
use App\Models\Kelas;
use App\Models\RiwayatMengajarGuru;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Notifications\VerifyPendingEmailNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;

class GuruManagementService
{
    public function __construct(
        private readonly GuruInvitationService $invitationService
    ) {
    }

    public function createGuru(
        array $data,
        ?UploadedFile $foto = null,
        bool $sendInvitation = false,
        ?User $actor = null
    ): array {
        $result = DB::transaction(function () use ($data, $foto, $sendInvitation, $actor) {
            return $this->createGuruInTransaction($data, $foto, $sendInvitation, $actor);
        });

        $emailStatus = null;
        if ($sendInvitation && $result['invitation'] && $result['plain_token'] && $result['user']) {
            $emailStatus = $this->invitationService->dispatchInvitationEmail(
                $result['guru'],
                $result['user'],
                $result['invitation'],
                $result['plain_token']
            );
        }

        $result['email_status'] = $emailStatus;
        return $result;
    }

    public function createGuruInTransaction(
        array $data,
        ?UploadedFile $foto = null,
        bool $sendInvitation = false,
        ?User $actor = null
    ): array {
        $nip = trim((string) ($data['nip'] ?? '')) ?: null;
        $email = isset($data['email']) && trim((string) $data['email']) !== ''
            ? strtolower(trim((string) $data['email']))
            : null;
        $noTelp = trim((string) ($data['no_telepon'] ?? ($data['no_hp'] ?? ''))) ?: null;

        $rawStatus = strtolower(trim((string) ($data['status'] ?? 'aktif')));
        if ($rawStatus === 'nonaktif') {
            $rawStatus = 'tidak_aktif';
        }
        $status = in_array($rawStatus, ['aktif', 'tidak_aktif', 'arsip'], true) ? $rawStatus : 'aktif';
        $isActive = $status === 'aktif';

        if ($sendInvitation && $email === null) {
            throw new InvalidArgumentException('Alamat email wajib diisi untuk mengirim undangan akun.');
        }

        if ($email !== null) {
            $existingUser = User::where('email', $email)->first();
            if ($existingUser) {
                throw new InvalidArgumentException("Alamat email {$email} sudah digunakan oleh akun pengguna lain.");
            }
        }

        $fotoPath = null;
        if ($foto) {
            $ext = strtolower($foto->getClientOriginalExtension() ?: 'jpg');
            $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'jpg';
            $fotoPath = $foto->storeAs('foto-profil/gurus', Str::random(32) . '.' . $safeExt, 'public');
        }

        try {
            $user = null;
            if ($email !== null) {
                $accountStatus = $sendInvitation
                    ? 'pending_invitation'
                    : ($isActive ? 'active' : 'inactive');

                $user = new User([
                    'name' => $data['nama_lengkap'],
                    'email' => $email,
                    'password' => Hash::make(Str::random(48)),
                    'account_status' => $accountStatus,
                    'foto_profil' => $fotoPath,
                ]);
                $user->forceFill([
                    'role' => 'guru', // Tidak pernah otomatis menjadi admin
                    'email_verified_at' => $sendInvitation ? null : ($data['auto_verify'] ?? false ? now() : null),
                ])->save();
            }

            $canManageTeachers = ($actor && $actor->isAdmin())
                ? (bool) ($data['can_manage_teachers'] ?? false)
                : false;

            $guru = new Guru([
                'user_id' => $user?->id,
                'nip' => $nip,
                'nama_lengkap' => trim((string) $data['nama_lengkap']),
                'jenis_kelamin' => $data['jenis_kelamin'] ?? 'P',
                'tempat_lahir' => trim((string) ($data['tempat_lahir'] ?? '')) ?: null,
                'tanggal_lahir' => !empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null,
                'email' => $email,
                'no_telepon' => $noTelp,
                'no_hp' => $noTelp,
                'alamat' => trim((string) ($data['alamat'] ?? '')) ?: null,
                'jabatan' => trim((string) ($data['jabatan'] ?? 'Guru Kelas')) ?: 'Guru Kelas',
                'tanggal_mulai_mengajar' => !empty($data['tanggal_mulai_mengajar']) ? $data['tanggal_mulai_mengajar'] : null,
                'is_active' => $isActive,
                'status' => $status,
                'foto' => $fotoPath,
            ]);
            $guru->forceFill(['can_manage_teachers' => $canManageTeachers])->save();
        } catch (\Throwable $e) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            throw $e;
        }

        if ($isActive && !empty($data['wali_kelas_id']) && !empty($data['tahun_ajaran_id'])) {
            $this->assignWaliKelasInTransaction(
                $guru,
                (int) $data['wali_kelas_id'],
                (int) $data['tahun_ajaran_id'],
                'Penugasan wali kelas saat pendaftaran guru baru',
                $actor
            );
        }

        $invitation = null;
        $plainToken = null;
        if ($sendInvitation && $user) {
            $issued = $this->invitationService->issueTokenInTransaction($guru, $user, $actor?->id);
            $invitation = $issued['invitation'];
            $plainToken = $issued['plain_token'];
        }

        AuditLog::log(
            'create',
            'gurus',
            $guru->id,
            "Menambahkan data guru: {$guru->nama_lengkap} (Jabatan: {$guru->jabatan}, Status: {$guru->status})",
            $actor?->id
        );

        return [
            'guru' => $guru,
            'user' => $user,
            'invitation' => $invitation,
            'plain_token' => $plainToken,
        ];
    }

    public function updateGuru(
        Guru $guru,
        array $data,
        ?UploadedFile $foto = null,
        ?User $actor = null
    ): array {
        $pendingVerificationPayload = null;

        $updatedGuru = DB::transaction(function () use ($guru, $data, $foto, $actor, &$pendingVerificationPayload) {
            $lockedGuru = Guru::with('user')->lockForUpdate()->findOrFail($guru->id);
            if ($lockedGuru->user && $lockedGuru->user->isAdmin() && !($actor && $actor->isAdmin())) {
                throw new InvalidArgumentException('Hanya Administrator utama yang berhak mengubah data akun Administrator.');
            }
            $oldSnapshot = [
                'nama_lengkap' => $lockedGuru->nama_lengkap,
                'nip' => $lockedGuru->nip,
                'jabatan' => $lockedGuru->jabatan,
                'email' => $lockedGuru->email,
                'status' => $lockedGuru->status,
                'can_manage_teachers' => (bool) $lockedGuru->can_manage_teachers,
            ];

            $nip = trim((string) ($data['nip'] ?? '')) ?: null;
            $newEmail = isset($data['email']) && trim((string) $data['email']) !== ''
                ? strtolower(trim((string) $data['email']))
                : null;
            $noTelp = trim((string) ($data['no_telepon'] ?? ($data['no_hp'] ?? ''))) ?: null;

            $rawStatus = strtolower(trim((string) ($data['status'] ?? $lockedGuru->status ?? 'aktif')));
            if ($rawStatus === 'nonaktif') {
                $rawStatus = 'tidak_aktif';
            }
            $status = in_array($rawStatus, ['aktif', 'tidak_aktif', 'arsip'], true) ? $rawStatus : 'aktif';
            $isActive = $status === 'aktif';

            $canManageManagers = $actor && $actor->isAdmin();
            $canManageTeachers = $actor && $actor->canManageTeachers();

            if ($canManageTeachers && !$isActive && $lockedGuru->getActiveKelasAmpuan()->isNotEmpty()) {
                throw new InvalidArgumentException(
                    'Guru ini masih bertugas sebagai Wali Kelas aktif. Gunakan prosedur nonaktif dengan guru pengganti atau lepaskan penugasan kelas terlebih dahulu.'
                );
            }

            $fotoPath = $lockedGuru->foto;
            $oldFotoToDelete = null;
            if ($foto) {
                $ext = strtolower($foto->getClientOriginalExtension() ?: 'jpg');
                $safeExt = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? $ext : 'jpg';
                $newPath = $foto->storeAs('foto-profil/gurus', Str::random(32) . '.' . $safeExt, 'public');

                if ($fotoPath && !Str::startsWith($fotoPath, ['http://', 'https://'])) {
                    $oldFotoToDelete = $fotoPath;
                }

                $fotoPath = $newPath;
                if ($lockedGuru->user) {
                    $lockedGuru->user->update(['foto_profil' => $newPath]);
                }
            }

            $requiresPendingVerification = $lockedGuru->user
                && $newEmail !== null
                && $newEmail !== $lockedGuru->user->email
                && $lockedGuru->user->email_verified_at !== null
                && ($lockedGuru->user->account_status ?? 'active') === 'active';

            $attributes = [
                'nama_lengkap' => trim((string) $data['nama_lengkap']),
                'jenis_kelamin' => $data['jenis_kelamin'] ?? $lockedGuru->jenis_kelamin,
                'tempat_lahir' => trim((string) ($data['tempat_lahir'] ?? '')) ?: null,
                'tanggal_lahir' => !empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null,
                'email' => $requiresPendingVerification ? $lockedGuru->email : $newEmail,
                'no_telepon' => $noTelp,
                'no_hp' => $noTelp,
                'alamat' => trim((string) ($data['alamat'] ?? '')) ?: null,
                'foto' => $fotoPath,
            ];

            if ($canManageTeachers) {
                $attributes['nip'] = $nip;
                $attributes['tanggal_mulai_mengajar'] = !empty($data['tanggal_mulai_mengajar']) ? $data['tanggal_mulai_mengajar'] : null;
                $attributes['jabatan'] = trim((string) ($data['jabatan'] ?? $lockedGuru->jabatan ?? 'Guru Kelas'));
                $attributes['status'] = $status;
                $attributes['is_active'] = $isActive;
                if ($isActive) {
                    $attributes['alasan_nonaktif'] = null;
                    $attributes['tanggal_nonaktif'] = null;
                }
            }

            $lockedGuru->fill($attributes);
            if ($canManageManagers && array_key_exists('can_manage_teachers', $data)) {
                $lockedGuru->forceFill(['can_manage_teachers' => (bool) $data['can_manage_teachers']]);
            }
            $lockedGuru->save();

            if ($oldFotoToDelete !== null) {
                DB::afterCommit(static function () use ($oldFotoToDelete) {
                    if (Storage::disk('public')->exists($oldFotoToDelete)) {
                        Storage::disk('public')->delete($oldFotoToDelete);
                    }
                });
            }

            // Tangani perubahan akun User secara aman tanpa mengubah password
            if ($lockedGuru->user) {
                $user = $lockedGuru->user;
                $user->name = $lockedGuru->nama_lengkap;

                if ($newEmail !== null && $newEmail !== $user->email) {
                    $taken = User::where('email', $newEmail)->where('id', '!=', $user->id)->exists();
                    if ($taken) {
                        throw new InvalidArgumentException("Alamat email {$newEmail} sudah digunakan oleh akun lain.");
                    }

                    if ($user->email_verified_at !== null && ($user->account_status ?? 'active') === 'active') {
                        // Prosedur verifikasi perubahan email yang aman
                        $user->pending_email = $newEmail;
                        $pendingVerificationPayload = ['user' => $user, 'email' => $newEmail];
                    } else {
                        $user->email = $newEmail;
                    }
                }

                if ($canManageTeachers && !$isActive && !$user->isAdmin()) {
                    $user->account_status = 'inactive';
                    $user->remember_token = Str::random(60);
                    $this->invalidateSessionsForUser($user->id);
                } elseif ($canManageTeachers && $isActive && ($user->account_status ?? 'active') === 'inactive') {
                    $user->account_status = 'active';
                }

                $user->save();
            }

            if ($canManageTeachers && array_key_exists('wali_kelas_id', $data) && !empty($data['tahun_ajaran_id'])) {
                $newWaliKelasId = !empty($data['wali_kelas_id']) ? (int) $data['wali_kelas_id'] : null;
                $taId = (int) $data['tahun_ajaran_id'];

                $previousClasses = Kelas::where('wali_kelas_id', $lockedGuru->id)
                    ->where('tahun_ajaran_id', $taId)
                    ->when($newWaliKelasId, fn ($q) => $q->where('id', '!=', $newWaliKelasId))
                    ->lockForUpdate()
                    ->get();

                foreach ($previousClasses as $prevCls) {
                    $prevCls->update(['wali_kelas_id' => null]);
                    RiwayatMengajarGuru::where('guru_id', $lockedGuru->id)
                        ->where('kelas_id', $prevCls->id)
                        ->where('tahun_ajaran_id', $taId)
                        ->where('status', 'aktif')
                        ->update([
                            'status' => 'selesai',
                            'tanggal_selesai' => now()->toDateString(),
                            'catatan' => $newWaliKelasId ? 'Dipindahkan ke rombel lain' : 'Penugasan wali kelas dilepaskan',
                        ]);
                }

                if ($newWaliKelasId && $isActive) {
                    $this->assignWaliKelasInTransaction(
                        $lockedGuru,
                        $newWaliKelasId,
                        $taId,
                        'Pembaruan penugasan wali kelas melalui edit data guru',
                        $actor
                    );
                }
            }

            $changes = [];
            if ($oldSnapshot['nama_lengkap'] !== $lockedGuru->nama_lengkap) {
                $changes[] = "nama: {$oldSnapshot['nama_lengkap']} -> {$lockedGuru->nama_lengkap}";
            }
            if ($oldSnapshot['status'] !== $lockedGuru->status) {
                $changes[] = "status: {$oldSnapshot['status']} -> {$lockedGuru->status}";
            }
            if ($oldSnapshot['jabatan'] !== $lockedGuru->jabatan) {
                $changes[] = "jabatan: {$oldSnapshot['jabatan']} -> {$lockedGuru->jabatan}";
            }
            if ($oldSnapshot['email'] !== $lockedGuru->email) {
                $changes[] = "email diperbarui";
            }
            if ($canManageManagers && $oldSnapshot['can_manage_teachers'] !== (bool) $lockedGuru->can_manage_teachers) {
                AuditLog::log(
                    'permission_change',
                    'gurus',
                    $lockedGuru->id,
                    "Perubahan hak kelola data guru untuk {$lockedGuru->nama_lengkap}: " . ($lockedGuru->can_manage_teachers ? 'Diizinkan' : 'Dicabut'),
                    $actor?->id
                );
            }

            AuditLog::log(
                'update',
                'gurus',
                $lockedGuru->id,
                "Perbarui data guru: {$lockedGuru->nama_lengkap}" . (!empty($changes) ? ' [' . implode('; ', $changes) . ']' : ''),
                $actor?->id
            );

            return $lockedGuru->fresh(['user', 'kelasAmpuan']);
        });

        $emailVerificationSent = false;
        if ($pendingVerificationPayload !== null) {
            try {
                $user = $pendingVerificationPayload['user'];
                $newEmail = $pendingVerificationPayload['email'];
                $verificationUrl = URL::temporarySignedRoute(
                    'profile.email.verify',
                    now()->addMinutes(60),
                    ['user' => $user->id, 'email' => $newEmail]
                );
                \Illuminate\Support\Facades\Notification::route('mail', $newEmail)
                    ->notify(new VerifyPendingEmailNotification($verificationUrl, $newEmail));
                $emailVerificationSent = true;
            } catch (\Throwable $e) {
                Log::warning('Gagal kirim email verifikasi perubahan email guru: ' . $e->getMessage());
            }
        }

        return [
            'guru' => $updatedGuru,
            'email_verification_sent' => $emailVerificationSent,
        ];
    }

    public function assignWaliKelas(
        Guru $guru,
        int $kelasId,
        int $tahunAjaranId,
        ?string $catatan = null,
        ?User $actor = null
    ): Kelas {
        return DB::transaction(function () use ($guru, $kelasId, $tahunAjaranId, $catatan, $actor) {
            return $this->assignWaliKelasInTransaction($guru, $kelasId, $tahunAjaranId, $catatan, $actor);
        });
    }

    public function assignWaliKelasInTransaction(
        Guru $guru,
        int $kelasId,
        int $tahunAjaranId,
        ?string $catatan = null,
        ?User $actor = null
    ): Kelas {
        $lockedGuru = Guru::lockForUpdate()->findOrFail($guru->id);
        if (!$lockedGuru->isActive()) {
            throw new InvalidArgumentException('Hanya guru berstatus Aktif yang dapat ditugaskan sebagai Wali Kelas.');
        }

        $sourceKelas = Kelas::lockForUpdate()->findOrFail($kelasId);
        $targetTa = TahunAjaran::findOrFail($tahunAjaranId);

        // Jika kelas sumber berasal dari tahun ajaran berbeda, jangan menimpa histori kelas tahun ajaran lama
        if ((int) $sourceKelas->tahun_ajaran_id !== (int) $targetTa->id) {
            $targetKelas = Kelas::firstOrCreate(
                [
                    'nama_kelas' => $sourceKelas->nama_kelas,
                    'tahun_ajaran_id' => $targetTa->id,
                ],
                [
                    'tingkat' => $sourceKelas->tingkat,
                    'kapasitas' => $sourceKelas->kapasitas ?? 20,
                    'status' => 'aktif',
                    'tahun_ajaran' => $targetTa->nama,
                    'deskripsi' => $sourceKelas->deskripsi,
                ]
            );
        } else {
            $targetKelas = $sourceKelas;
        }

        $previousWaliId = $targetKelas->wali_kelas_id;

        if ($previousWaliId && (int) $previousWaliId !== (int) $lockedGuru->id) {
            RiwayatMengajarGuru::where('guru_id', $previousWaliId)
                ->where('kelas_id', $targetKelas->id)
                ->where('tahun_ajaran_id', $targetTa->id)
                ->where('status', 'aktif')
                ->update([
                    'status' => 'selesai',
                    'tanggal_selesai' => now()->toDateString(),
                    'catatan' => 'Digantikan oleh ' . $lockedGuru->nama_lengkap,
                ]);
        }

        $targetKelas->update([
            'wali_kelas_id' => $lockedGuru->id,
            'tahun_ajaran' => $targetTa->nama,
        ]);

        RiwayatMengajarGuru::updateOrCreate(
            [
                'guru_id' => $lockedGuru->id,
                'kelas_id' => $targetKelas->id,
                'tahun_ajaran_id' => $targetTa->id,
                'status' => 'aktif',
            ],
            [
                'nama_kelas' => $targetKelas->nama_kelas,
                'tahun_ajaran' => $targetTa->nama,
                'jabatan' => 'Wali Kelas',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => null,
                'catatan' => $catatan ?: "Penugasan wali kelas {$targetKelas->nama_kelas} T.A. {$targetTa->nama}",
            ]
        );

        AuditLog::log(
            'assign_wali_kelas',
            'kelas',
            $targetKelas->id,
            "Menugaskan {$lockedGuru->nama_lengkap} sebagai Wali Kelas {$targetKelas->nama_kelas} ({$targetTa->nama})",
            $actor?->id
        );

        return $targetKelas;
    }

    public function deactivateGuru(
        Guru $guru,
        ?string $alasan = null,
        ?int $replacementWaliId = null,
        bool $unassignWaliKelas = false,
        ?User $actor = null
    ): void {
        DB::transaction(function () use ($guru, $alasan, $replacementWaliId, $unassignWaliKelas, $actor) {
            $lockedGuru = Guru::with('user')->lockForUpdate()->findOrFail($guru->id);
            $activeClasses = $lockedGuru->getActiveKelasAmpuan();

            if ($activeClasses->isNotEmpty()) {
                if (!$unassignWaliKelas && empty($replacementWaliId)) {
                    throw new InvalidArgumentException(
                        'Guru ini masih bertugas sebagai Wali Kelas. Pilih guru pengganti atau centang opsi lepaskan penugasan.'
                    );
                }

                $replacementGuru = null;
                if (!empty($replacementWaliId)) {
                    $replacementGuru = Guru::lockForUpdate()->findOrFail($replacementWaliId);
                    if (!$replacementGuru->isActive() || $replacementGuru->id === $lockedGuru->id) {
                        throw new InvalidArgumentException('Wali kelas pengganti harus guru aktif yang berbeda.');
                    }
                }

                foreach ($activeClasses as $cls) {
                    RiwayatMengajarGuru::where('guru_id', $lockedGuru->id)
                        ->where('kelas_id', $cls->id)
                        ->where('status', 'aktif')
                        ->update([
                            'status' => 'selesai',
                            'tanggal_selesai' => now()->toDateString(),
                            'catatan' => 'Guru dinonaktifkan: ' . ($alasan ?: 'Tidak dijelaskan'),
                        ]);

                    if ($replacementGuru) {
                        $cls->update(['wali_kelas_id' => $replacementGuru->id]);
                        if ($cls->tahun_ajaran_id) {
                            RiwayatMengajarGuru::updateOrCreate(
                                [
                                    'guru_id' => $replacementGuru->id,
                                    'kelas_id' => $cls->id,
                                    'tahun_ajaran_id' => $cls->tahun_ajaran_id,
                                    'status' => 'aktif',
                                ],
                                [
                                    'nama_kelas' => $cls->nama_kelas,
                                    'tahun_ajaran' => $cls->tahunAjaran?->nama ?? ($cls->tahun_ajaran ?? ''),
                                    'jabatan' => 'Wali Kelas',
                                    'tanggal_mulai' => now()->toDateString(),
                                    'catatan' => "Pengganti wali kelas dari {$lockedGuru->nama_lengkap}",
                                ]
                            );
                        }
                        AuditLog::log(
                            'update',
                            'kelas',
                            $cls->id,
                            "Pengalihan wali kelas {$cls->nama_kelas} dari {$lockedGuru->nama_lengkap} ke {$replacementGuru->nama_lengkap}",
                            $actor?->id
                        );
                    } else {
                        $cls->update(['wali_kelas_id' => null]);
                        AuditLog::log(
                            'update',
                            'kelas',
                            $cls->id,
                            "Pelepasan penugasan wali kelas {$cls->nama_kelas} akibat guru dinonaktifkan",
                            $actor?->id
                        );
                    }
                }
            }

            $lockedGuru->update([
                'is_active' => false,
                'status' => 'tidak_aktif',
                'alasan_nonaktif' => $alasan ?: 'Dinonaktifkan oleh administrator',
                'tanggal_nonaktif' => now()->toDateString(),
            ]);

            if ($lockedGuru->user && !$lockedGuru->user->isAdmin()) {
                $lockedGuru->user->forceFill([
                    'account_status' => 'inactive',
                    'remember_token' => Str::random(60),
                ])->save();
                $this->invalidateSessionsForUser($lockedGuru->user->id);
            }

            GuruInvitation::where('guru_id', $lockedGuru->id)
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            AuditLog::log(
                'status_change',
                'gurus',
                $lockedGuru->id,
                "Menonaktifkan guru {$lockedGuru->nama_lengkap}. Alasan: " . ($alasan ?: '-'),
                $actor?->id
            );
        });
    }

    public function archiveGuru(Guru $guru, ?User $actor = null): void
    {
        DB::transaction(function () use ($guru, $actor) {
            $lockedGuru = Guru::with('user')->lockForUpdate()->findOrFail($guru->id);
            if ($lockedGuru->getActiveKelasAmpuan()->isNotEmpty()) {
                throw new InvalidArgumentException(
                    "Guru {$lockedGuru->nama_lengkap} masih menjadi Wali Kelas aktif. Alihkan penugasan sebelum mengarsipkan."
                );
            }

            $lockedGuru->update([
                'is_active' => false,
                'status' => 'arsip',
            ]);

            GuruInvitation::where('guru_id', $lockedGuru->id)
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            if ($lockedGuru->user && !$lockedGuru->user->isAdmin()) {
                $lockedGuru->user->forceFill([
                    'account_status' => 'inactive',
                    'remember_token' => Str::random(60),
                ])->save();
                $this->invalidateSessionsForUser($lockedGuru->user->id);
            }

            AuditLog::log(
                'archive',
                'gurus',
                $lockedGuru->id,
                "Mengarsipkan data guru: {$lockedGuru->nama_lengkap}",
                $actor?->id
            );
        });
    }

    public function restoreGuru(Guru $guru, ?User $actor = null): void
    {
        DB::transaction(function () use ($guru, $actor) {
            $lockedGuru = Guru::with('user')->lockForUpdate()->findOrFail($guru->id);
            $lockedGuru->update([
                'is_active' => true,
                'status' => 'aktif',
                'alasan_nonaktif' => null,
                'tanggal_nonaktif' => null,
            ]);

            if ($lockedGuru->user && ($lockedGuru->user->account_status ?? 'active') === 'inactive') {
                $hasUnacceptedInvite = $lockedGuru->invitations()
                    ->whereNull('accepted_at')
                    ->whereNull('revoked_at')
                    ->exists();

                $lockedGuru->user->update([
                    'account_status' => $hasUnacceptedInvite && $lockedGuru->user->email_verified_at === null
                        ? 'pending_invitation'
                        : 'active',
                ]);
            }

            AuditLog::log(
                'restore',
                'gurus',
                $lockedGuru->id,
                "Mengaktifkan kembali guru {$lockedGuru->nama_lengkap}",
                $actor?->id
            );
        });
    }

    public function deletePermanently(Guru $guru, ?User $actor = null): array
    {
        return DB::transaction(function () use ($guru, $actor) {
            // Re-lock dan periksa ulang seluruh relasi dalam transaksi untuk mencegah race condition
            $lockedGuru = Guru::with('user')->lockForUpdate()->findOrFail($guru->id);
            $check = $lockedGuru->checkSafeDeletion();

            if (!$check['can_delete']) {
                return [
                    'deleted' => false,
                    'reason' => $check['reason'],
                ];
            }

            $id = $lockedGuru->id;
            $nama = $lockedGuru->nama_lengkap;
            $fotoPath = $lockedGuru->foto;
            $linkedUser = $lockedGuru->user;

            $lockedGuru->delete();

            if ($linkedUser && !$linkedUser->isAdmin()) {
                $hasAnyRecords = $linkedUser->pengumumans()->exists()
                    || $linkedUser->laporanAktivitas()->exists()
                    || $linkedUser->auditLogs()->exists()
                    || $linkedUser->notifikasis()->exists();

                if (!$hasAnyRecords) {
                    $this->invalidateSessionsForUser($linkedUser->id);
                    $linkedUser->delete();
                } else {
                    $linkedUser->update(['account_status' => 'inactive']);
                }
            }

            if ($fotoPath && !Str::startsWith($fotoPath, ['http://', 'https://'])) {
                DB::afterCommit(static function () use ($fotoPath) {
                    if (Storage::disk('public')->exists($fotoPath)) {
                        Storage::disk('public')->delete($fotoPath);
                    }
                });
            }

            AuditLog::log(
                'delete',
                'gurus',
                $id,
                "Menghapus permanen data guru tanpa relasi historis: {$nama}",
                $actor?->id
            );

            return [
                'deleted' => true,
                'reason' => "Data guru {$nama} berhasil dihapus permanen karena tidak memiliki keterkaitan relasi akademik.",
            ];
        });
    }

    public function bulkProcess(array $guruIds, string $action, User $actor): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $guruIds))));
        $succeeded = [];
        $rejected = [];

        if (empty($ids)) {
            return ['succeeded' => [], 'rejected' => []];
        }

        $activeTa = \App\Models\TahunAjaran::active();
        $guruMap = Guru::with(['user', 'kelasAmpuan'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        foreach ($ids as $id) {
            /** @var Guru|null $guru */
            $guru = $guruMap->get($id);
            if (!$guru) {
                $rejected[] = ['nama' => "ID #{$id}", 'reason' => 'Data guru tidak ditemukan.'];
                continue;
            }

            $ability = $action === 'deactivate' ? 'deactivate' : 'archive';
            if (!Gate::forUser($actor)->allows($ability, $guru)) {
                $rejected[] = ['nama' => $guru->nama_lengkap, 'reason' => 'Tidak diizinkan oleh kebijakan keamanan.'];
                continue;
            }

            if ($guru->getActiveKelasAmpuan($activeTa)->isNotEmpty()) {
                $rejected[] = ['nama' => $guru->nama_lengkap, 'reason' => 'Masih menjadi Wali Kelas aktif. Alihkan penugasan terlebih dahulu.'];
                continue;
            }

            try {
                if ($action === 'deactivate') {
                    $this->deactivateGuru($guru, 'Penonaktifan massal oleh administrator', null, false, $actor);
                } else {
                    $this->archiveGuru($guru, $actor);
                }
                $succeeded[] = $guru->nama_lengkap;
            } catch (\Throwable $e) {
                $rejected[] = ['nama' => $guru->nama_lengkap, 'reason' => $e->getMessage()];
            }
        }

        return [
            'succeeded' => $succeeded,
            'rejected' => $rejected,
        ];
    }

    public function invalidateSessionsForUser(?int $userId): void
    {
        if (!$userId) {
            return;
        }

        try {
            DB::table('sessions')->where('user_id', $userId)->delete();
        } catch (\Throwable $e) {
            Log::warning('Gagal menghapus sesi database pengguna: ' . $e->getMessage());
        }
    }
}

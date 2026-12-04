<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Guru;
use App\Models\GuruInvitation;
use App\Models\User;
use App\Notifications\GuruAccountInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class GuruInvitationService
{
    public function issueTokenInTransaction(
        Guru $guru,
        User $user,
        ?int $invitedById = null,
        int $ttlHours = 48
    ): array {
        // Batalkan seluruh token undangan lama yang belum digunakan
        GuruInvitation::where('guru_id', $guru->id)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $plainToken = Str::random(64);
        $expiresAt = now()->addHours($ttlHours);

        $invitation = GuruInvitation::create([
            'guru_id' => $guru->id,
            'user_id' => $user->id,
            'email' => $user->email,
            'token_hash' => hash('sha256', $plainToken),
            'invited_by' => $invitedById,
            'expires_at' => $expiresAt,
        ]);

        return [
            'invitation' => $invitation,
            'plain_token' => $plainToken,
        ];
    }

    public function dispatchInvitationEmail(
        Guru $guru,
        User $user,
        GuruInvitation $invitation,
        string $plainToken
    ): array {
        $acceptUrl = route('guru.invitation.accept', ['token' => $plainToken]);

        try {
            $user->notify(new GuruAccountInvitationNotification(
                $guru->nama_lengkap,
                $acceptUrl,
                $invitation->expires_at
            ));

            $invitation->update([
                'last_sent_at' => now(),
                'send_error' => null,
            ]);

            return [
                'sent' => true,
                'message' => "Email undangan aktivasi berhasil dikirim ke {$user->email}.",
            ];
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim undangan akun guru: ' . $e->getMessage(), [
                'guru_id' => $guru->id,
                'invitation_id' => $invitation->id,
            ]);

            $invitation->update([
                'send_error' => Str::limit($e->getMessage(), 240),
            ]);

            return [
                'sent' => false,
                'message' => 'Data guru tersimpan, namun email undangan gagal dikirim. Anda dapat mengirim ulang nanti.',
            ];
        }
    }

    public function resendInvitation(Guru $guru, ?User $actor = null): array
    {
        if (empty($guru->email)) {
            throw new InvalidArgumentException('Guru belum memiliki alamat email untuk dikirimkan undangan.');
        }

        if ($guru->user && $guru->user->isAdmin()) {
            throw new InvalidArgumentException('Akun Administrator tidak dapat diundang melalui alur undangan guru.');
        }

        $issued = DB::transaction(function () use ($guru, $actor) {
            $email = strtolower(trim((string) $guru->email));
            $user = $guru->user;

            if (!$user) {
                $existingUser = User::where('email', $email)->first();
                if ($existingUser) {
                    throw new InvalidArgumentException("Email {$email} sudah digunakan oleh akun pengguna lain.");
                }

                $user = new User([
                    'name' => $guru->nama_lengkap,
                    'email' => $email,
                    'password' => Hash::make(Str::random(48)),
                    'account_status' => 'pending_invitation',
                ]);
                $user->forceFill([
                    'role' => 'guru',
                    'email_verified_at' => null,
                ])->save();

                $guru->update(['user_id' => $user->id]);
            } elseif ($user->email_verified_at === null) {
                $user->update([
                    'email' => $email,
                    'account_status' => 'pending_invitation',
                ]);
            }

            $tokenData = $this->issueTokenInTransaction($guru, $user, $actor?->id);

            AuditLog::log(
                'invite_sent',
                'guru_invitations',
                $tokenData['invitation']->id,
                "Mengirim undangan aktivasi akun guru untuk {$guru->nama_lengkap} ({$email})",
                $actor?->id
            );

            return array_merge($tokenData, ['user' => $user]);
        });

        return $this->dispatchInvitationEmail(
            $guru,
            $issued['user'],
            $issued['invitation'],
            $issued['plain_token']
        );
    }

    public function findByToken(string $plainToken): ?GuruInvitation
    {
        if (trim($plainToken) === '') {
            return null;
        }

        return GuruInvitation::with(['guru', 'user'])
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();
    }

    public function acceptInvitation(string $plainToken, string $newPassword): Guru
    {
        $tokenHash = hash('sha256', $plainToken);

        return DB::transaction(function () use ($tokenHash, $newPassword) {
            $invitation = GuruInvitation::lockForUpdate()
                ->where('token_hash', $tokenHash)
                ->first();

            if (!$invitation) {
                throw new InvalidArgumentException('Tautan undangan tidak valid atau tidak ditemukan.');
            }

            if ($invitation->isAccepted()) {
                throw new InvalidArgumentException('Tautan undangan ini sudah pernah digunakan sebelumnya.');
            }

            if ($invitation->isRevoked()) {
                throw new InvalidArgumentException('Tautan undangan ini telah dibatalkan oleh Administrator.');
            }

            if ($invitation->isExpired()) {
                throw new InvalidArgumentException('Tautan undangan telah kedaluwarsa. Hubungi Administrator untuk kirim ulang.');
            }

            $user = User::lockForUpdate()->findOrFail($invitation->user_id);
            $guru = Guru::lockForUpdate()->findOrFail($invitation->guru_id);

            if ($guru->isArchived() || (($guru->status ?? 'aktif') === 'tidak_aktif' && ($user->account_status ?? '') === 'inactive')) {
                throw new InvalidArgumentException('Akun guru ini telah dinonaktifkan atau diarsipkan oleh Administrator.');
            }

            // Pastikan undangan selalu menetapkan peran guru (tidak pernah escalate menjadi admin)
            $updateRole = $user->role === 'admin' ? 'admin' : 'guru';

            $user->forceFill([
                'password' => Hash::make($newPassword),
                'role' => $updateRole,
                'account_status' => 'active',
                'email_verified_at' => now(),
                'remember_token' => Str::random(60),
            ])->save();

            $invitation->update([
                'accepted_at' => now(),
            ]);

            if (!$guru->isArchived()) {
                $guru->update([
                    'status' => 'aktif',
                    'is_active' => true,
                    'alasan_nonaktif' => null,
                    'tanggal_nonaktif' => null,
                ]);
            }

            AuditLog::log(
                'invitation_accepted',
                'users',
                $user->id,
                "Guru {$guru->nama_lengkap} mengaktifkan akun dan membuat kata sandi melalui tautan undangan.",
                $user->id
            );

            return $guru->fresh(['user']);
        });
    }
}

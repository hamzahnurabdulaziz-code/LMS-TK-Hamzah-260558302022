<?php

namespace App\Http\Requests\Profile;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi pembaruan profil akun (nama & foto profil).
 * Perubahan email sengaja tidak diterima di sini; wajib melalui alur
 * ProfileAction::updateEmail() (current_password + signed URL).
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'foto_profil' => ['nullable', 'file', 'mimes:jpeg,jpg', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'foto_profil.mimes' => 'Format foto profil harus berupa berkas JPG atau JPEG.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }
}

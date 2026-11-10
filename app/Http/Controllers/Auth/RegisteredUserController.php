<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Guru;
use App\Models\Wali;
use App\Models\Siswa;
use App\Models\Notifikasi;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view with santri data for linking.
     */
    public function create(): View
    {
        $siswas = Siswa::with('kelasModel')->orderBy('nama_lengkap')->get();
        return view('auth.register', compact('siswas'));
    }

    /**
     * Handle an incoming registration request matching ERD & dbdiagram.
     */
    public function store(Request $request): RedirectResponse
    {
        $role = $request->input('role', 'wali_murid');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['nullable', 'in:wali_murid,guru'],
        ];

        if ($role === 'wali_murid') {
            $rules['no_hp'] = ['nullable', 'string', 'max:25'];
            $rules['alamat'] = ['nullable', 'string'];
            $rules['hubungan'] = ['nullable', 'string', 'max:50'];
            $rules['siswa_id'] = ['nullable'];
        } elseif ($role === 'guru') {
            $rules['nip'] = ['nullable', 'string', 'max:50', 'unique:gurus,nip'];
            $rules['jenis_kelamin'] = ['nullable', 'in:L,P'];
            $rules['jabatan'] = ['nullable', 'string', 'max:100'];
            $rules['no_hp'] = ['nullable', 'string', 'max:25'];
            $rules['alamat'] = ['nullable', 'string'];
        }

        $request->validate($rules);

        // 1. Create User
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $role,
            'email_verified_at' => now(),
        ]);

        // 2. Role-specific creation and ERD linking
        if ($role === 'wali_murid') {
            $wali = Wali::create([
                'user_id' => $user->id,
                'nama' => $request->name,
                'no_hp' => $request->no_hp ?? '-',
                'alamat' => $request->alamat,
            ]);

            // Hubungkan dengan Data Santri (PIVOT: siswa_wali_murid)
            $siswaId = $request->input('siswa_id');
            if ($siswaId && $siswaId !== 'new') {
                $siswa = Siswa::find($siswaId);
                if ($siswa) {
                    $wali->siswas()->attach($siswa->id, [
                        'hubungan' => $request->hubungan ?? 'Orang Tua'
                    ]);

                    // Update nomor kontak orang tua di tabel siswas jika belum ada
                    if (empty($siswa->no_hp_orang_tua)) {
                        $siswa->update([
                            'nama_orang_tua' => $request->name,
                            'no_hp_orang_tua' => $request->no_hp,
                        ]);
                    }
                }
            } elseif ($request->filled('nama_santri_baru')) {
                // Santri Baru didaftarkan langsung oleh orang tua
                $nisGenerated = 'TKIT-' . date('y') . str_pad(Siswa::count() + 1, 2, '0', STR_PAD_LEFT);
                $siswa = Siswa::create([
                    'nis' => $nisGenerated,
                    'nama_lengkap' => $request->nama_santri_baru,
                    'jenis_kelamin' => $request->input('jk_santri_baru', 'L'),
                    'tanggal_lahir' => $request->input('tgl_lahir_santri_baru', now()->subYears(4)->toDateString()),
                    'alamat' => $request->alamat,
                    'nama_orang_tua' => $request->name,
                    'no_hp_orang_tua' => $request->no_hp,
                    'status' => 'aktif',
                    'tahun_ajaran' => '2026/2027',
                ]);

                $wali->siswas()->attach($siswa->id, [
                    'hubungan' => $request->hubungan ?? 'Orang Tua'
                ]);
            }

            // Buat Notifikasi Selamat Datang untuk Wali Santri
            Notifikasi::create([
                'user_id' => $user->id,
                'wali_murid_id' => $wali->id,
                'judul' => 'Ahlan Wa Sahlan di Portal TKIT Al-Kautsar',
                'isi' => 'Selamat datang Bapak/Ibu ' . $user->name . '. Akun Anda telah berhasil terhubung dengan sistem informasi sekolah. Anda dapat memantau observasi perkembangan dan presensi ananda secara langsung.',
                'dibaca_pada' => null,
            ]);
        } elseif ($role === 'guru') {
            Guru::create([
                'user_id' => $user->id,
                'nip' => !empty($request->nip) ? trim($request->nip) : null,
                'nama_lengkap' => $request->name,
                'jenis_kelamin' => $request->jenis_kelamin ?: 'P',
                'jabatan' => $request->jabatan ?: 'Guru Kelas',
                'email' => $request->email,
                'no_telepon' => $request->no_hp,
                'no_hp' => $request->no_hp,
                'alamat' => $request->alamat,
                'status' => 'aktif',
                'is_active' => true,
            ]);
        }

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', [], false))->with('success', 'Akun berhasil didaftarkan dan Anda telah berhasil masuk ke sistem!');
    }
}

<?php

namespace App\Livewire\Auth;

use App\Models\Guru;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Wali;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class Register extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $role = 'wali_murid'; // wali_murid, guru
    public string $no_hp = '';
    public string $alamat = '';
    public string $hubungan = 'Ayah';
    public string $siswa_id = '';
    public string $nip = '';
    public string $jenis_kelamin = 'P';

    protected function rules(): array
    {
        $base = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|confirmed|min:8',
            'role' => 'required|in:wali_murid,guru',
            'no_hp' => 'required|string|max:20',
            'alamat' => 'required|string|max:500',
        ];

        if ($this->role === 'wali_murid') {
            $base['siswa_id'] = 'required|exists:siswas,id';
            $base['hubungan'] = 'required|in:Ayah,Ibu,Wali';
        } else {
            $base['nip'] = 'required|string|max:30|unique:gurus,nip';
            $base['jenis_kelamin'] = 'required|in:L,P';
        }

        return $base;
    }

    public function register()
    {
        $this->validate();

        $user = DB::transaction(function () {
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => Hash::make($this->password),
                'role' => $this->role,
            ]);

            if ($this->role === 'wali_murid') {
                $wali = Wali::create([
                    'user_id' => $user->id,
                    'nama' => $this->name,
                    'no_hp' => $this->no_hp,
                    'alamat' => $this->alamat,
                ]);

                if (!empty($this->siswa_id)) {
                    $wali->siswas()->syncWithoutDetaching([
                        $this->siswa_id => ['hubungan' => $this->hubungan],
                    ]);
                }
            } else {
                Guru::create([
                    'user_id' => $user->id,
                    'nama_lengkap' => $this->name,
                    'nip' => $this->nip,
                    'jenis_kelamin' => $this->jenis_kelamin,
                    'email' => $this->email,
                    'no_telepon' => $this->no_hp,
                    'no_hp' => $this->no_hp,
                    'alamat' => $this->alamat,
                    'jabatan' => 'Tenaga Pendidik',
                    'is_active' => true,
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('dashboard');
    }

    public function render()
    {
        $siswas = Siswa::orderBy('nama_lengkap')->get();

        return view('livewire.auth.register', [
            'siswas' => $siswas,
        ]);
    }
}

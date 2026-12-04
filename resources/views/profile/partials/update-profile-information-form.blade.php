<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <!-- FOTO PROFIL JPG/JPEG -->
        <div>
            <x-input-label for="foto_profil" :value="__('Foto Profil (JPG / JPEG)')" />
            <div class="mt-2 flex items-center gap-4">
                <img id="avatar-preview" src="{{ $user->foto_url }}" alt="{{ $user->name }}" class="w-16 h-16 rounded-full object-cover border-2 border-emerald-500 shadow-sm">
                <div>
                    <input id="foto_profil" name="foto_profil" type="file" accept=".jpg,.jpeg,image/jpeg" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer" onchange="previewProfilePhoto(this)">
                    <p class="text-[11px] text-slate-500 mt-1">Format berkas .jpg / .jpeg, maksimal ukuran 2 MB.</p>
                </div>
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('foto_profil')" />
        </div>

        <script>
            function previewProfilePhoto(input) {
                if (input.files && input.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.getElementById('avatar-preview').src = e.target.result;
                    };
                    reader.readAsDataURL(input.files[0]);
                }
            }
        </script>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="email" :value="__('Email')" />
                @if ($user->hasVerifiedEmail())
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Terverifikasi
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                        ⚠️ Belum Diverifikasi
                    </span>
                @endif
            </div>

            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full bg-slate-50 text-slate-500 cursor-not-allowed" :value="old('email', $user->email)" readonly aria-readonly="true" autocomplete="username" />
            <p class="mt-1 text-xs text-slate-500">Untuk mengganti alamat email akun, silakan gunakan bagian <strong>Ubah Alamat Email</strong> di bawah.</p>
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 p-3 rounded-xl bg-amber-50 border border-amber-200">
                    <p class="text-xs text-amber-900 leading-relaxed">
                        Alamat email Anda saat ini belum diverifikasi. Silakan klik tautan di bawah untuk mengirim ulang email verifikasi.
                    </p>

                    <button type="submit" form="send-verification" class="mt-2 text-xs font-bold text-amber-800 hover:text-amber-950 underline cursor-pointer">
                        Kirim Ulang Email Verifikasi Akun
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-bold text-xs text-emerald-700">
                            ✓ Tautan verifikasi baru telah berhasil dikirimkan ke kotak masuk email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>

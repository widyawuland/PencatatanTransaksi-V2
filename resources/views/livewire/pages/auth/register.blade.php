<?php

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        // Livewire Validation (runs on server side)
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        // Tambahkan flash message sukses sebelum redirect
        session()->flash('success_register', 'Pendaftaran berhasil! Selamat datang.');

        $this->redirect(RouteServiceProvider::HOME, navigate: true);
    }
}; ?>

<div>
    <!-- Tambahkan SweetAlert2 via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Hapus wire:submit dari form, ganti dengan onsubmit="return false" atau biarkan kosong -->
    <form id="register-form" onsubmit="return false;">
        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input wire:model="password" id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}" wire:navigate>
                {{ __('Already registered?') }}
            </a>

            <!-- Ubah type menjadi button dan tambahkan id -->
            <x-primary-button type="button" id="register-btn" class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</div>

<script>
    // Fungsi bantuan untuk validasi format email dasar
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    document.addEventListener('livewire:initialized', () => {
        const registerBtn = document.getElementById('register-btn');

        registerBtn.addEventListener('click', function() {
            // Ambil nilai input
            const nameValue = document.getElementById('name').value.trim();
            const emailValue = document.getElementById('email').value.trim();
            const passwordValue = document.getElementById('password').value.trim();
            const passwordConfirmationValue = document.getElementById('password_confirmation').value.trim();

            // Ambil elemen input untuk fokus
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const passwordConfirmationInput = document.getElementById('password_confirmation');

            let errorMessage = '';
            let fieldToFocus = null;

            // 1. Cek Nama kosong
            if (!nameValue) {
                errorMessage = 'Kolom Nama wajib diisi.';
                fieldToFocus = nameInput;
            } 
            // 2. Cek Email kosong
            else if (!emailValue) {
                errorMessage = 'Kolom Email wajib diisi.';
                fieldToFocus = emailInput;
            }
            // 3. Cek Format Email
            else if (!isValidEmail(emailValue)) { 
                errorMessage = 'Pastikan alamat email berisi tanda "@" dan nama domain yang benar (contoh: user@gmail.com).';
                fieldToFocus = emailInput;
            }
            // 4. Cek Password kosong
            else if (!passwordValue) {
                errorMessage = 'Kolom Password wajib diisi.';
                fieldToFocus = passwordInput;
            }
            // 5. Cek Panjang Password (minimal 8 karakter sesuai aturan Livewire/Laravel)
            else if (passwordValue.length < 8) {
                errorMessage = 'Password minimal harus 8 karakter.';
                fieldToFocus = passwordInput;
            }
            // 6. Cek Konfirmasi Password kosong
            else if (!passwordConfirmationValue) {
                errorMessage = 'Kolom Konfirmasi Password wajib diisi.';
                fieldToFocus = passwordConfirmationInput;
            }
            // 7. Cek Konfirmasi Password harus sama dengan Password
            else if (passwordValue !== passwordConfirmationValue) {
                errorMessage = 'Konfirmasi Password tidak cocok dengan Password.';
                fieldToFocus = passwordConfirmationInput;
            }

            // Tampilkan Peringatan jika ada validasi yang gagal
            if (errorMessage) {
                Swal.fire({
                    title: 'Peringatan',
                    text: errorMessage,
                    icon: 'warning',
                    confirmButtonText: 'Oke',
                    confirmButtonColor: '#f59e0b' // Warna Oranye
                }).then(() => {
                    if (fieldToFocus) {
                        fieldToFocus.focus();
                    }
                });
                return; // Hentikan proses jika validasi gagal
            }
            
            // Tampilkan Konfirmasi sebelum memanggil Livewire jika semua validasi sisi klien berhasil
            Swal.fire({
                title: 'Konfirmasi Pendaftaran',
                text: `Anda akan mendaftar dengan nama ${nameValue} dan email ${emailValue}. Lanjutkan?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981', // Hijau
                cancelButtonColor: '#6c757d', // Abu-abu
                confirmButtonText: 'Ya, Daftar Sekarang!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Tampilkan loading saat memproses
                    Swal.fire({
                        title: 'Memproses...',
                        text: 'Mohon tunggu sebentar saat pendaftaran diproses.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                            // Panggil method Livewire 'register'
                            @this.call('register'); 
                        }
                    });
                }
            });
        });

        // Tampilkan pop-up sukses setelah redirect jika ada flash session (tetap dipertahankan)
        @if (session('success_register'))
            Swal.close(); // Tutup loading jika masih terbuka (walaupun seharusnya sudah redirect)
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '{{ session('success_register') }}',
                showConfirmButton: false,
                timer: 3000
            });
        @endif
    });
</script>
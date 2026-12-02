<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * F-01 Autentikasi.
 * - Masuk dengan NIM/NIP atau email.
 * - Pesan gagal tidak menyebut kolom mana yang salah, tetapi menampilkan sisa percobaan.
 * - N kali gagal berturut-turut: akun terkunci M menit (NFR-07, config/sarpras.php).
 * - Sesi berakhir setelah sarpras.session_lifetime_minutes tidak aktif.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'NIM/NIP atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $generic = 'Gagal masuk. NIM/NIP, email, atau kata sandi tidak cocok.';
        $user = User::where('identifier', $data['login'])->orWhere('email', $data['login'])->first();

        if (! $user) {
            return back()->withInput($request->only('login'))->with('login_error', $generic);
        }

        if ($user->isLocked()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60));

            return back()->withInput($request->only('login'))
                ->with('login_error', "Akun terkunci sementara. Terlalu banyak percobaan gagal. Coba lagi dalam {$minutes} menit.");
        }

        if (! $user->is_active) {
            return back()->withInput($request->only('login'))
                ->with('login_error', 'Akun dinonaktifkan. Hubungi Super Admin.');
        }

        if (! Hash::check($data['password'], $user->password)) {
            $user->failed_attempts++;
            if ($user->failed_attempts >= config('sarpras.login_max_attempts')) {
                $lockMinutes = config('sarpras.login_lock_minutes');
                $user->forceFill(['failed_attempts' => 0, 'locked_until' => now()->addMinutes($lockMinutes)])->save();

                return back()->withInput($request->only('login'))
                    ->with('login_error', 'Akun terkunci sementara. Terlalu banyak percobaan gagal. Coba lagi dalam ' . $lockMinutes . ' menit.');
            }
            $user->save();
            $left = config('sarpras.login_max_attempts') - $user->failed_attempts;

            return back()->withInput($request->only('login'))
                ->with('login_error', "{$generic} Sisa percobaan: {$left}.");
        }

        $user->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute()));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    /** Peminjam mendaftar sendiri; akun admin dibuat Super Admin. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'identifier' => ['required', 'string', 'max:30', 'unique:users,identifier'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'organization' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'identifier.unique' => 'NIM/NIP sudah terdaftar.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $user = User::create($data + ['role' => User::PEMINJAM]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('catalog.index')->with('success', 'Akun berhasil dibuat. Selamat datang!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
            return redirect()->route('mitra.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = trim($credentials['email']);
        $remember = $request->boolean('remember');

        $authenticated = Auth::attempt(['email' => strtolower($loginInput), 'password' => $credentials['password']], $remember)
            || Auth::attempt(['email' => $loginInput, 'password' => $credentials['password']], $remember);

        if (!$authenticated) {
            $userByName = User::whereRaw('LOWER(name) = ?', [strtolower($loginInput)])->first();
            if ($userByName && Hash::check($credentials['password'], $userByName->password)) {
                Auth::login($userByName, $remember);
                $authenticated = true;
            }
        }

        if ($authenticated) {
            $request->session()->regenerate();

            $user = Auth::user();
            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))->with('success', 'Selamat datang kembali, ' . $user->name . '!');
            }

            return redirect()->intended(route('mitra.dashboard'))->with('success', 'Selamat datang di Sistem Penilaian Petugas BPS, ' . $user->name . '!');
        }

        return back()->withInput($request->only('email', 'remember'))->withErrors([
            'email' => 'Kombinasi email/username atau password tidak sesuai.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }

    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('auth.forgot-password');
    }

    public function handleForgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'phone' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'email.required' => 'Email terdaftar wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.required' => 'Nomor HP terdaftar wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (!$user) {
            return back()->withInput()->withErrors(['email' => 'Akun dengan email tersebut tidak ditemukan dalam sistem.']);
        }

        // Compare normalized phone numbers (strip non-digits)
        $inputPhoneDigits = preg_replace('/\D/', '', $validated['phone']);
        $userPhoneDigits = preg_replace('/\D/', '', $user->phone ?? ($user->officer->phone ?? ''));

        $isPhoneMatched = false;

        if (!empty($userPhoneDigits) && !empty($inputPhoneDigits)) {
            // Match exact or match trailing 8-9 digits (handles 08... vs 628...)
            if ($userPhoneDigits === $inputPhoneDigits || 
                str_ends_with($userPhoneDigits, substr($inputPhoneDigits, -8)) || 
                str_ends_with($inputPhoneDigits, substr($userPhoneDigits, -8))) {
                $isPhoneMatched = true;
            }
        } elseif ($user->isAdmin()) {
            // Admin fallback if phone was not initially set
            $isPhoneMatched = true;
        }

        if (!$isPhoneMatched) {
            return back()->withInput()->withErrors(['phone' => 'Nomor HP yang Anda masukkan tidak cocok dengan data terdaftar pada akun ini. Silakan hubungi Administrator Organik BPS jika nomor HP Anda telah berubah.']);
        }

        // Update password
        $user->password = Hash::make($validated['password']);
        $user->save();

        return redirect()->route('login')->with('success', 'Password untuk akun ' . $user->email . ' berhasil diubah! Silakan login dengan password baru.');
    }

    public function profile()
    {
        $user = Auth::user();
        return view('profile.index', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->name = $validated['name'];
        $user->phone = $validated['phone'];
        $user->district = $validated['district'];
        $user->village = $validated['village'];

        if (!empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }

        $user->save();

        if ($user->officer) {
            $user->officer->update([
                'name' => $user->name,
                'phone' => $user->phone,
                'district' => $user->district,
                'village' => $user->village,
            ]);
        }

        return back()->with('success', 'Profil dan informasi akun berhasil diperbarui.');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Officer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Handle user login via API
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kombinasi email atau password tidak sesuai.',
            ], 422);
        }

        // Generate or reuse persistent api_token
        if (empty($user->api_token)) {
            $user->api_token = Str::random(60);
            $user->save();
        }

        // Auto link / ensure officer record
        $officer = $user->officer;
        if (!$officer && $user->isMitra()) {
            $officer = Officer::firstOrCreate(
                ['email' => $user->email],
                [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'district' => $user->district,
                    'village' => $user->village,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil. Selamat datang, ' . $user->name . '!',
            'data' => [
                'token' => $user->api_token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role, // 'admin' or 'mitra'
                    'phone' => $user->phone,
                    'district' => $user->district,
                    'village' => $user->village,
                ],
                'officer' => $officer ? [
                    'id' => $officer->id,
                    'name' => $officer->name,
                    'phone' => $officer->phone,
                    'district' => $officer->district,
                    'village' => $officer->village,
                    'is_blacklisted' => (bool)$officer->is_blacklisted,
                ] : null,
            ],
        ]);
    }

    /**
     * Get authenticated user profile & officer details
     */
    public function me(): JsonResponse
    {
        $user = Auth::user();
        $officer = $user->officer;

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'phone' => $user->phone,
                    'district' => $user->district,
                    'village' => $user->village,
                ],
                'officer' => $officer ? [
                    'id' => $officer->id,
                    'name' => $officer->name,
                    'phone' => $officer->phone,
                    'district' => $officer->district,
                    'village' => $officer->village,
                    'is_blacklisted' => (bool)$officer->is_blacklisted,
                ] : null,
            ],
        ]);
    }

    /**
     * Update user profile & password
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'current_password' => ['nullable', 'required_with:new_password'],
            'new_password' => ['nullable', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
        ]);

        if (!empty($validated['new_password'])) {
            if (!Hash::check($validated['current_password'] ?? '', $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password saat ini tidak sesuai.',
                ], 422);
            }
            $user->password = Hash::make($validated['new_password']);
        }

        $user->name = $validated['name'];
        $user->phone = $validated['phone'] ?? $user->phone;
        $user->district = $validated['district'] ?? $user->district;
        $user->village = $validated['village'] ?? $user->village;
        $user->save();

        if ($user->officer) {
            $user->officer->update([
                'name' => $user->name,
                'phone' => $user->phone,
                'district' => $user->district,
                'village' => $user->village,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'user' => $user,
                'officer' => $user->officer,
            ],
        ]);
    }

    /**
     * Handle self-service forgot password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'phone' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'email.required' => 'Email terdaftar wajib diisi.',
            'phone.required' => 'Nomor HP terdaftar wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        $inputPhoneDigits = preg_replace('/\D/', '', $validated['phone']);
        $userPhoneDigits = preg_replace('/\D/', '', $user->phone ?? ($user->officer->phone ?? ''));

        $isPhoneMatched = false;
        if (!empty($userPhoneDigits) && !empty($inputPhoneDigits)) {
            if ($userPhoneDigits === $inputPhoneDigits || 
                str_ends_with($userPhoneDigits, substr($inputPhoneDigits, -8)) || 
                str_ends_with($inputPhoneDigits, substr($userPhoneDigits, -8))) {
                $isPhoneMatched = true;
            }
        } elseif ($user->isAdmin()) {
            $isPhoneMatched = true;
        }

        if (!$isPhoneMatched) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor HP yang dimasukkan tidak cocok dengan data akun terdaftar.',
            ], 422);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah. Silakan login dengan password baru.',
        ]);
    }

    /**
     * Handle logout
     */
    public function logout(): JsonResponse
    {
        $user = Auth::user();
        if ($user) {
            $user->api_token = null;
            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Anda telah berhasil logout.',
        ]);
    }
}

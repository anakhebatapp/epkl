<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login and return auth token
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'username' => ['Username atau password salah.'],
            ]);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak aktif. Hubungi admin.',
            ], 403);
        }

        // Create token with device name for tracking
        $deviceName = $request->input('device_name', 'unknown');
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil!',
            'data' => [
                'user' => $this->formatUser($user),
                'token' => $token,
            ],
        ]);
    }

    /**
     * Logout (revoke current token)
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Get current user profile
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load(['kelas', 'company', 'guruPembimbing']);

        return response()->json([
            'success' => true,
            'data' => $this->formatUser($user),
        ]);
    }

    /**
     * Change password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Password lama salah.'],
            ]);
        }

        $user->update(['password' => $request->new_password]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'username' => 'sometimes|string|max:255|unique:users,username,' . $user->id,
            'password' => 'nullable|string|min:6',
            'company_id' => 'nullable|exists:companies,id',
            'guru_pembimbing_id' => 'nullable|exists:users,id',
            'pembimbing_industri' => 'nullable|string|max:255',
        ]);

        $data = $request->only(['name', 'username', 'company_id', 'guru_pembimbing_id', 'pembimbing_industri']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        // Reload relationships for formatted response
        $user->load(['kelas', 'company', 'guruPembimbing']);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->formatUser($user),
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'nis_nip' => $user->nis_nip,
            'role' => $user->role,
            'jurusan' => $user->jurusan,
            'class' => $user->kelas ? [
                'id' => $user->kelas->id,
                'name' => $user->kelas->name,
                'jurusan' => $user->kelas->jurusan,
            ] : null,
            'company' => $user->company ? [
                'id' => $user->company->id,
                'name' => $user->company->name,
                'address' => $user->company->alamat,
                'owner_name' => $user->company->owner_name,
                'latitude' => $user->company->latitude,
                'longitude' => $user->company->longitude,
                'latitude_2' => $user->company->latitude_2,
                'longitude_2' => $user->company->longitude_2,
                'latitude_3' => $user->company->latitude_3,
                'longitude_3' => $user->company->longitude_3,
                'latitude_4' => $user->company->latitude_4,
                'longitude_4' => $user->company->longitude_4,
            ] : null,
            'guru_pembimbing' => $user->guruPembimbing ? [
                'id' => $user->guruPembimbing->id,
                'name' => $user->guruPembimbing->name,
            ] : null,
            'pembimbing_industri' => $user->pembimbing_industri,
            'wa_group_link' => $user->wa_group_link,
            'avatar' => $user->avatar,
            'is_active' => $user->is_active,
            'is_demo' => $user->is_demo,
        ];
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nomor_hp' => ['required', 'string', 'regex:/^[0-9]{10,}$/', 'unique:users,nomor_hp'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => 'Pelanggan '.$data['nomor_hp'],
            'nomor_hp' => $data['nomor_hp'],
            'password' => $data['password'],
            'role' => 'pelanggan',
        ]);

        return $this->issueToken($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nomor_hp' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('nomor_hp', $data['nomor_hp'])->where('role', 'pelanggan')->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'credentials' => 'Nomor HP atau password salah.',
            ]);
        }

        return $this->issueToken($user);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['password_lama'], $user->password)) {
            throw ValidationException::withMessages([
                'password_lama' => 'Password lama tidak sesuai.',
            ]);
        }

        $user->update([
            'password' => $data['password_baru'],
            'must_change_password' => false,
        ]);

        return response()->json(['message' => 'Password berhasil diperbarui.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('api_token')->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    private function issueToken(User $user, int $status = 200): JsonResponse
    {
        $plainTextToken = bin2hex(random_bytes(32));
        $expiresAt = now()->addDays(30);
        ApiToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $plainTextToken,
            'expires_at' => $expiresAt->toISOString(),
            'password_change_required' => $user->must_change_password,
            'customer' => [
                'id' => $user->id,
                'nama' => $user->name,
                'nomor_hp' => $user->nomor_hp,
            ],
        ], $status);
    }
}

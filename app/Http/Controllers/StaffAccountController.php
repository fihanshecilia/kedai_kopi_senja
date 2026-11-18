<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffAccountController extends Controller
{
    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['password_lama'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'password_lama' => 'Password lama tidak sesuai.',
            ]);
        }

        $request->user()->update(['password' => $data['password_baru']]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }

    public function resetCustomerPassword(Request $request)
    {
        $data = $request->validate([
            'nomor_hp' => ['required', 'string', 'regex:/^[0-9]{10,}$/'],
        ]);

        $customer = User::where('nomor_hp', $data['nomor_hp'])
            ->where('role', 'pelanggan')
            ->first();

        if (! $customer) {
            return back()->withErrors(['nomor_hp' => 'Pelanggan tidak ditemukan.'])->withInput();
        }

        $temporaryPassword = bin2hex(random_bytes(5));
        $customer->update([
            'password' => $temporaryPassword,
            'must_change_password' => true,
        ]);
        ApiToken::where('user_id', $customer->id)->delete();

        return back()->with('temporary_password', $temporaryPassword);
    }
}

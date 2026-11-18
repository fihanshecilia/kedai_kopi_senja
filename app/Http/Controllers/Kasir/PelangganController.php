<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $pelanggans = User::query()
            ->where('role', 'pelanggan')
            ->withCount('pesanans')
            ->when($filters['q'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('nomor_hp', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('kasir.pelanggan.index', compact('pelanggans', 'filters'));
    }

    public function show(User $pelanggan)
    {
        abort_unless($pelanggan->role === 'pelanggan', 404);
        $pelanggan->load(['pesanans' => fn ($query) => $query->with('detailPesanans')->latest()->limit(10)]);

        return view('kasir.pelanggan.show', compact('pelanggan'));
    }
}

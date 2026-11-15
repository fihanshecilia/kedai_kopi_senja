<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bahan;

class BahanController extends Controller
{
    public function index()
    {
        $bahans = Bahan::orederBy('nama')->paginate(10);
        return view('manajer.bahan.index', compact('bahans'));
    }
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255|unique:bahans,nama',
            'satuan_dasar' => 'required|in:g,ml,pcs',
            'harga satuan' => 'required|numeric|min:0',
            'batas_minimum' => 'required|numeric|min:0',
            'stok' => 'required|numeric|min:0',
        ]);
        $namaNormalized = trim(preg_replace('/\s+', ' ', $request->nama));
        $exists = Bahan::whereRaw('LOWER(nama) = ?', [strtolower($namaNormalized)])->exists();

        if ($exists) {
            return back()->withErrors(['nama' => 'Nama bahan sudah terdaftar.'])->withInput();
        }
        Bahan::create([
            'nama' => $namaNormalized,
            'satuan_dasar' => $request->satuan_dasar,
            'harga_satuan' => $request->harga_satuan,
            'batas_minimum' => $request->batas_minimum,
            'stok' => $request->stok,
        ]);
        return redirect()->route('manajer.bahan.index')->with('success', 'bahan berhasil ditambahkan.');
    }
}

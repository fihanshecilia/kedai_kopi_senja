<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::orderBy('nama')->paginate(10);
        return view('manajer.menu.index', compact('menus'));
    }

    public function create()
    {
        return view('manajer.menu.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => 'required|string',
            'harga_jual' => 'required|numeric|min:0',
            'status_aktif' => 'required|boolean',
            'status_ketersediaan' => 'required|string',
        ]);

        Menu::create($request->all());

        return redirect()->route('manajer.menu.index')->with('success', 'Menu berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $menu = Menu::findOrFail($id);
        return view('manajer.menu.edit', compact('menu'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => 'required|string',
            'harga_jual' => 'required|numeric|min:0',
            'status_aktif' => 'required|boolean',
            'status_ketersediaan' => 'required|string',
        ]);

        $menu = Menu::findOrFail($id);
        $menu->update($request->all());

        return redirect()->route('manajer.menu.index')->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->delete();

        return redirect()->route('manajer.menu.index')->with('success', 'Menu berhasil dihapus.');
    }
}
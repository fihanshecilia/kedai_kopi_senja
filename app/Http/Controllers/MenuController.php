<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::orderBy('nama')->paginate(10);

        return view('manajer.menu.index', compact('menus'));
    }

    public function create()
    {
        $categories = $this->categoryNames();

        return view('manajer.menu.create', compact('categories'));
    }

    public function store(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => ['required', 'string', 'max:100', Rule::in($this->categoryNames())],
            'harga_jual' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'status_aktif' => 'required|boolean',
        ]);

        $menu = Menu::create($data + ['status_ketersediaan' => 'habis']);
        $orders->refreshMenuAvailability();

        return redirect()->route('manajer.resep.index', ['menu_id' => $menu->id_menu])
            ->with('success', "Menu {$menu->nama} berhasil ditambahkan. Lengkapi resepnya.");
    }

    public function edit(Menu $menu)
    {
        $categories = $this->categoryNames($menu->kategori);

        return view('manajer.menu.edit', compact('menu', 'categories'));
    }

    public function update(Request $request, Menu $menu, OrderService $orders)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => ['required', 'string', 'max:100', Rule::in($this->categoryNames($menu->kategori))],
            'harga_jual' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
            'status_aktif' => 'required|boolean',
        ]);

        $menu->update($data);
        $orders->refreshMenuAvailability();

        return redirect()->route('manajer.menu.index')->with('success', 'Menu berhasil diperbarui.');
    }

    private function categoryNames(?string $current = null): array
    {
        $categories = DB::table('menu_categories')->orderBy('nama_kategori')->pluck('nama_kategori')
            ->merge(Menu::query()->distinct()->pluck('kategori'))
            ->filter()
            ->unique()
            ->values();

        if ($current !== null && ! $categories->contains($current)) {
            $categories->push($current);
        }

        return $categories->all();
    }

    public function destroy(Menu $menu)
    {
        if ($menu->detailPesanans()->exists()) {
            return back()->withErrors([
                'menu' => 'Menu tidak dapat dihapus karena sudah tercatat pada pesanan.',
            ]);
        }

        $menu->delete();

        return redirect()->route('manajer.menu.index')->with('success', 'Menu berhasil dihapus.');
    }

    public function toggleStatus(Menu $menu, OrderService $orders)
    {
        $menu->update(['status_aktif' => ! $menu->status_aktif]);
        $orders->refreshMenuAvailability();

        return back()->with('success', 'Status menu berhasil diperbarui.');
    }
}

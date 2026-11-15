<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Menu;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::paginate(7);
        return view('manajer.menu.index', compact('menus'));
    }
}

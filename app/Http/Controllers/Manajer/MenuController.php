<?php

namespace App\Http\Controllers\Manajer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\models\Menu;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::orderBy('nama')->paginate(10);
        return view('manajer.menus.index', compact('menus'));
    }
}

<?php

namespace App\Models;

use App\Services\AutomaticCodeGenerator;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'menus';

    protected $primaryKey = 'id_menu';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Menu $menu) {
            $menu->kode = app(AutomaticCodeGenerator::class)->next('menu');
        });
    }

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function reseps()
    {
        return $this->hasMany(Resep::class, 'id_menu', 'id_menu');
    }

    public function detailPesanans()
    {
        return $this->hasMany(DetailPesanan::class, 'id_menu', 'id_menu');
    }
}

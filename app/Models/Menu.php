<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'menus';
    protected $primaryKey = 'id_menu';

    protected $fillable = [
        'nama',
        'kategori',
        'harga_jual',
        'status_aktif',
        'status_ketersediaan',
    ];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'status_aktif' => 'boolean',
    ];

    public function reseps(): HasMany
    {
        return $this->hasMany(Resep::class, 'id_menu', 'id_menu');
    }

    public function detailPesanans(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_menu', 'id_menu');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    protected $table = 'bahans';
    protected $primaryKey = 'id_bahan';

    protected $fillable = [
        'nama',
        'satuan_dasar',
        'harga_satuan',
        'batas_minimum',
        'stok',
        'harga_diperbarui_pada',
    ];

    protected $casts = [
        'harga_satuan' => 'decimal:2',
        'batas_minimum' => 'decimal:2',
        'stok' => 'decimal:2',
        'harga_diperbarui_pada' => 'datetime',
    ];

    public function reseps(): HasMany
    {
        return $this->hasMany(Resep::class, 'id_bahan', 'id_bahan');
    }
}

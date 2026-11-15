<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bahan extends Model
{
    protected $table = 'bahans';
    protected $primaryKey = 'id_bahan';
    protected $guarded = [];

    public function reseps()
    {
        return $this->hasMany(Resep::class, 'id_bahan', 'id_bahan');
    }

    public function stokMasuks()
    {
        return $this->hasMany(StokMasuk::class, 'id_bahan', 'id_bahan');
    }
}
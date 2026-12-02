<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokPenyesuaian extends Model
{
    protected $table = 'stok_penyesuaians';

    protected $guarded = [];

    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

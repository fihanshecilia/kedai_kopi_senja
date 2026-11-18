<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananBahan extends Model
{
    protected $table = 'pesanan_bahans';

    protected $guarded = [];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }
}

<?php

namespace App\Models;

use App\Services\AutomaticCodeGenerator;
use Illuminate\Database\Eloquent\Model;

class Bahan extends Model
{
    protected $table = 'bahans';

    protected $primaryKey = 'id_bahan';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Bahan $bahan) {
            $bahan->kode = app(AutomaticCodeGenerator::class)->next('bahan');
        });
    }

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'harga_tersedia' => 'boolean',
            'harga_diperbarui_pada' => 'datetime',
        ];
    }

    public function reseps()
    {
        return $this->hasMany(Resep::class, 'id_bahan', 'id_bahan');
    }

    public function stokMasuks()
    {
        return $this->hasMany(StokMasuk::class, 'id_bahan', 'id_bahan');
    }

    public function stokPenyesuaians()
    {
        return $this->hasMany(StokPenyesuaian::class, 'id_bahan', 'id_bahan');
    }
}

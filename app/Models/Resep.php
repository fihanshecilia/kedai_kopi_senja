<?php

namespace App\Models;

use App\Services\AutomaticCodeGenerator;
use Illuminate\Database\Eloquent\Model;

class Resep extends Model
{
    protected $table = 'reseps';

    protected $primaryKey = 'id_resep';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Resep $resep) {
            $resep->kode = app(AutomaticCodeGenerator::class)->next('resep');
        });
    }

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }

    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'id_bahan', 'id_bahan');
    }
}

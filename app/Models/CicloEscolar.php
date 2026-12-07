<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CicloEscolar extends Model
{
    protected $table = 'ciclos_escolares';
    protected $primaryKey = 'idCiclos_escolares';
    public $timestamps = false;
    protected $fillable = ['Nombre', 'fecha_inicio', 'fecha_fin', 'activo'];

    protected function casts(): array
    {
        return ['fecha_inicio' => 'date:Y-m-d', 'fecha_fin' => 'date:Y-m-d', 'activo' => 'boolean'];
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class, 'idCiclos_escolares', 'idCiclos_escolares');
    }

    public function diasNoLaborables(): HasMany
    {
        return $this->hasMany(DiaNoLaborable::class, 'idCiclos_escolares', 'idCiclos_escolares');
    }
}

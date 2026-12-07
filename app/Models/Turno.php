<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Turno extends Model
{
    protected $table = 'turnos';
    protected $primaryKey = 'idTurnos';
    public $timestamps = false;
    protected $fillable = ['nombre', 'hora_entrada', 'hora_salida'];

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class, 'idTurnos', 'idTurnos');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Maestro extends Model
{
    protected $table = 'maestros';
    protected $primaryKey = 'idMaestros';
    public $timestamps = false;
    protected $fillable = ['idUsuarios', 'Nombre', 'ap_paterno', 'ap_materno', 'telefono'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'idUsuarios', 'idUsuarios');
    }

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class, 'idMaestros', 'idMaestros');
    }
}

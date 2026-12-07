<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MotivoJustificacion extends Model
{
    protected $table = 'motivos_justificacion';
    protected $primaryKey = 'idMotivos_justificacion';
    public $timestamps = false;
    protected $fillable = ['nombre', 'descripcion'];

    public function justificaciones(): HasMany
    {
        return $this->hasMany(Justificacion::class, 'idMotivos_justificacion', 'idMotivos_justificacion');
    }
}

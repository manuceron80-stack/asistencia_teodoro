<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstadoAsistencia extends Model
{
    protected $table = 'estado_asistencia';
    protected $primaryKey = 'idEstado_asistencia';
    public $timestamps = false;
    protected $fillable = ['nombre', 'Descripcion'];

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class, 'idEstado_asistencia', 'idEstado_asistencia');
    }

    /** Resuelve el id por nombre para no fijar IDs en el código. */
    public static function idPorNombre(string $nombre): int
    {
        return (int) static::where('nombre', $nombre)->value('idEstado_asistencia');
    }
}

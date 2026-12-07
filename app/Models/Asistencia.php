<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Asistencia extends Model
{
    protected $table = 'asistencias';
    protected $primaryKey = 'idAsistencias';
    public $timestamps = false;
    protected $fillable = ['idInscripciones', 'idEstado_asistencia', 'fecha', 'hora_registro', 'observacion'];

    protected function casts(): array
    {
        return ['fecha' => 'date:Y-m-d'];
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'idInscripciones', 'idInscripciones');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoAsistencia::class, 'idEstado_asistencia', 'idEstado_asistencia');
    }

    public function justificacion(): HasOne
    {
        return $this->hasOne(Justificacion::class, 'idAsistencias', 'idAsistencias');
    }
}

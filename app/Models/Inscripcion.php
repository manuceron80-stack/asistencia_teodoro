<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inscripcion extends Model
{
    protected $table = 'inscripciones';
    protected $primaryKey = 'idInscripciones';
    public $timestamps = false;
    protected $fillable = ['idAlumnos', 'idGrupos', 'idCiclos_escolares', 'numero_lista', 'fecha_inscripcion'];

    protected function casts(): array
    {
        return ['fecha_inscripcion' => 'date:Y-m-d'];
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'idAlumnos', 'idAlumnos');
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class, 'idGrupos', 'idGrupos');
    }

    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloEscolar::class, 'idCiclos_escolares', 'idCiclos_escolares');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class, 'idInscripciones', 'idInscripciones');
    }
}

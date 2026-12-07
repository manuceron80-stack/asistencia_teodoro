<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grupo extends Model
{
    protected $table = 'grupos';
    protected $primaryKey = 'idGrupos';
    public $timestamps = false;
    protected $fillable = ['idMaestros', 'idGrados', 'idCiclos_escolares', 'idTurnos', 'idAulas', 'nombre_Grupo'];

    public function maestro(): BelongsTo
    {
        return $this->belongsTo(Maestro::class, 'idMaestros', 'idMaestros');
    }

    public function grado(): BelongsTo
    {
        return $this->belongsTo(Grado::class, 'idGrados', 'idGrados');
    }

    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloEscolar::class, 'idCiclos_escolares', 'idCiclos_escolares');
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class, 'idTurnos', 'idTurnos');
    }

    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class, 'idAulas', 'idAulas');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'idGrupos', 'idGrupos');
    }
}

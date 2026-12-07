<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alumno extends Model
{
    protected $table = 'alumnos';
    protected $primaryKey = 'idAlumnos';
    public $timestamps = false;
    protected $fillable = ['idTutores', 'CURP', 'nombre', 'ap_paterno', 'ap_materno', 'fecha_nacimiento', 'activo'];

    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date:Y-m-d', 'activo' => 'boolean'];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'idTutores', 'idTutores');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'idAlumnos', 'idAlumnos');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tutor extends Model
{
    protected $table = 'tutores';
    protected $primaryKey = 'idTutores';
    public $timestamps = false;
    protected $fillable = ['nombre', 'ap_paterno', 'ap_materno', 'telefono'];

    public function alumnos(): HasMany
    {
        return $this->hasMany(Alumno::class, 'idTutores', 'idTutores');
    }
}

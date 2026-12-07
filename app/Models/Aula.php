<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aula extends Model
{
    protected $table = 'aulas';
    protected $primaryKey = 'idAulas';
    public $timestamps = false;
    protected $fillable = ['nombre', 'capacidad', 'descripcion'];

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class, 'idAulas', 'idAulas');
    }
}

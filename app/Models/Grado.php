<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grado extends Model
{
    protected $table = 'grados';
    protected $primaryKey = 'idGrados';
    public $timestamps = false;
    protected $fillable = ['Numero', 'descripcion'];

    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class, 'idGrados', 'idGrados');
    }
}

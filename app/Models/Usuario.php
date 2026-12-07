<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';
    protected $primaryKey = 'idUsuarios';
    public $timestamps = false;

    protected $fillable = ['Usuario', 'Contrasena', 'rol', 'activo'];
    protected $hidden = ['Contrasena'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'Contrasena' => 'hashed'];
    }

    // La columna de contraseña no se llama "password".
    public function getAuthPasswordName(): string
    {
        return 'Contrasena';
    }

    // La tabla no tiene remember_token.
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function esAdministrador(): bool
    {
        return $this->rol === 'administrador';
    }

    public function maestro(): HasOne
    {
        return $this->hasOne(Maestro::class, 'idUsuarios', 'idUsuarios');
    }
}

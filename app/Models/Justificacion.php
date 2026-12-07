<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Justificacion extends Model
{
    protected $table = 'justificaciones';
    protected $primaryKey = 'idJustificaciones';
    public $timestamps = false;
    protected $fillable = ['idAsistencias', 'idMotivos_justificacion', 'motivo', 'fecha_registro', 'Documento'];

    // El nombre del archivo en disco es interno; la API solo expone si hay documento.
    protected $hidden = ['Documento'];
    protected $appends = ['tiene_documento'];

    protected function casts(): array
    {
        return ['fecha_registro' => 'date:Y-m-d'];
    }

    public function getTieneDocumentoAttribute(): bool
    {
        return ! empty($this->attributes['Documento']);
    }

    public function asistencia(): BelongsTo
    {
        return $this->belongsTo(Asistencia::class, 'idAsistencias', 'idAsistencias');
    }

    public function motivoCatalogo(): BelongsTo
    {
        return $this->belongsTo(MotivoJustificacion::class, 'idMotivos_justificacion', 'idMotivos_justificacion');
    }
}

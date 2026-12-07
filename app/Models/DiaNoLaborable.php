<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiaNoLaborable extends Model
{
    protected $table = 'dias_no_laborables';
    protected $primaryKey = 'idDias_no_laborables';
    public $timestamps = false;
    protected $fillable = ['idCiclos_escolares', 'fecha', 'motivo'];

    protected function casts(): array
    {
        return ['fecha' => 'date:Y-m-d'];
    }

    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloEscolar::class, 'idCiclos_escolares', 'idCiclos_escolares');
    }
}

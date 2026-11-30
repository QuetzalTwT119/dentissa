<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IotSesionAsiento extends Model
{
    protected $table = 'iot_sesiones_asiento';

    public $timestamps = false;

    protected $fillable = [
        'asiento_numero',
        'hilera',
        'apertura_puerta_id',
        'ocupado_desde',
        'ocupado_hasta',
        'duracion_segundos',
    ];

    protected $casts = [
        'asiento_numero' => 'integer',
        'ocupado_desde' => 'datetime',
        'ocupado_hasta' => 'datetime',
        'duracion_segundos' => 'integer',
    ];

    public function aperturaPuerta(): BelongsTo
    {
        return $this->belongsTo(IotAperturaPuerta::class, 'apertura_puerta_id');
    }
}
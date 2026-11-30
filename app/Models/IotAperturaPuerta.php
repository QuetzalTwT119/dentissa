<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IotAperturaPuerta extends Model
{
    protected $table = 'iot_aperturas_puerta';

    public $timestamps = false;

    protected $fillable = [
        'origen',
        'codigo_qr',
        'usuario_id',
        'nombre_mostrar',
        'abierta_at',
    ];

    protected $casts = [
        'abierta_at' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function sesionesAsiento(): HasMany
    {
        return $this->hasMany(IotSesionAsiento::class, 'apertura_puerta_id');
    }
}
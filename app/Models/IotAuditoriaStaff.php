<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IotAuditoriaStaff extends Model
{
    protected $table = 'iot_auditoria_staff';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'usuario_nombre',
        'rol_etiqueta',
        'categoria',
        'origen',
        'dispositivo',
        'accion',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
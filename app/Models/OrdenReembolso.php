<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenReembolso extends Model
{
    protected $table = 'orden_reembolsos';

    protected $fillable = [
        'orden_id',
        'user_id',
        'revisado_por',
        'importe',
        'tipo',
        'motivo',
        'respuesta_admin',
        'estado',
        'solicitado_at',
        'fecha_limite_solicitud',
        'revisado_at',
        'procesado_at',
        'mercadopago_refund_id',
        'idempotency_key',
        'respuesta_pasarela',
        'error_pasarela',
    ];

    protected function casts(): array
    {
        return [
            'importe' => 'decimal:2',
            'respuesta_pasarela' => 'array',
            'solicitado_at' => 'datetime',
            'fecha_limite_solicitud' => 'datetime',
            'revisado_at' => 'datetime',
            'procesado_at' => 'datetime',
        ];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class, 'orden_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'revisado_por'
        );
    }
}
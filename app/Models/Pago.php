<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'pagos';

    const UPDATED_AT = null;

    protected $fillable = [
        'cliente_id',
        'pedido_id',
        'reserva_id',
        'caja_id',
        'monto',
        'monto_recibido',
        'cambio',
        'metodo',
        'estado',
        'notas',
        'transaction_id',
        'fecha_pago',
    ];

    protected function casts(): array
    {
        return [
            'monto'          => 'decimal:2',
            'monto_recibido' => 'decimal:2',
            'cambio'         => 'decimal:2',
            'fecha_pago'     => 'datetime',
            'created_at'     => 'datetime',
        ];
    }

    public static function metodos(): array
    {
        return [
            'efectivo'      => 'Efectivo',
            'tarjeta'       => 'Tarjeta',
            'transferencia' => 'Transferencia',
            'mercadopago'   => 'MercadoPago',
            'paypal'        => 'PayPal',
            'otro'          => 'Otro',
        ];
    }

    public static function estados(): array
    {
        return [
            'pendiente'   => 'Pendiente',
            'completado'  => 'Completado',
            'fallido'     => 'Fallido',
            'reembolsado' => 'Reembolsado',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }
}
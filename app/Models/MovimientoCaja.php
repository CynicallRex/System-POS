<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoCaja extends Model
{
    protected $table = 'movimientos_caja';

    const UPDATED_AT = null;

    protected $fillable = [
        'caja_id',
        'tipo',
        'origen',
        'monto',
        'descripcion',
        'referencia_id',
    ];

    protected function casts(): array
    {
        return [
            'monto'      => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public static function tipos(): array
    {
        return [
            'ingreso' => 'Ingreso',
            'egreso'  => 'Egreso',
        ];
    }

    public static function origenes(): array
    {
        return [
            'venta'   => 'Venta',
            'reserva' => 'Reserva',
            'gasto'   => 'Gasto',
            'ajuste'  => 'Ajuste',
        ];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }
}
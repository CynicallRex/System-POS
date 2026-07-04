<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoStock extends Model
{
    protected $table = 'movimientos_stock';

    // Solo tiene created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'producto_id',
        'tipo',
        'cantidad',
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'cantidad'   => 'integer',
            'created_at' => 'datetime',
        ];
    }

    const TIPO_ENTRADA = 'entrada';
    const TIPO_SALIDA  = 'salida';
    const TIPO_AJUSTE  = 'ajuste';

    public static function tipos(): array
    {
        return [
            self::TIPO_ENTRADA => 'Entrada',
            self::TIPO_SALIDA  => 'Salida',
            self::TIPO_AJUSTE  => 'Ajuste',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
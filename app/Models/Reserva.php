<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reserva extends Model
{
    use SoftDeletes;

    protected $table = 'reservas';

    protected $fillable = [
        'cliente_id',
        'cabana_id',
        'check_in',
        'check_out',
        'num_huespedes',
        'total',
        'estado',
        'notas',
        'empleado_id',
    ];

    protected function casts(): array
    {
        return [
            'check_in'      => 'date',
            'check_out'     => 'date',
            'total'         => 'decimal:2',
            'num_huespedes' => 'integer',
            'deleted_at'    => 'datetime',
        ];
    }

    // ─── Constantes ───────────────────────────────────────────────

    const ESTADO_PENDIENTE   = 'pendiente';
    const ESTADO_CONFIRMADA  = 'confirmada';
    const ESTADO_CANCELADA   = 'cancelada';
    const ESTADO_COMPLETADA  = 'completada';

    public static function estados(): array
    {
        return [
            self::ESTADO_PENDIENTE  => 'Pendiente',
            self::ESTADO_CONFIRMADA => 'Confirmada',
            self::ESTADO_CANCELADA  => 'Cancelada',
            self::ESTADO_COMPLETADA => 'Completada',
        ];
    }

    public static function coloresEstado(): array
    {
        return [
            self::ESTADO_PENDIENTE  => 'warning',
            self::ESTADO_CONFIRMADA => 'success',
            self::ESTADO_CANCELADA  => 'danger',
            self::ESTADO_COMPLETADA => 'info',
        ];
    }

    // ─── Relaciones ───────────────────────────────────────────────

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function cabana(): BelongsTo
    {
        return $this->belongsTo(Cabana::class, 'cabana_id');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    // ─── Helpers ──────────────────────────────────────────────────

    public function getNochesAttribute(): int
    {
        return $this->check_in->diffInDays($this->check_out);
    }

    public function scopeActivas($query)
    {
        return $query->whereIn('estado', [self::ESTADO_PENDIENTE, self::ESTADO_CONFIRMADA]);
    }
}
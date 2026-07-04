<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Caja extends Model
{
    protected $table = 'cajas';

    const UPDATED_AT = null;

    protected $fillable = [
        'empleado_id',
        'usuario_id',
        'fecha_apertura',
        'fecha_cierre',
        'monto_inicial',
        'monto_final',
        'estado',
        'diferencia',
    ];

    protected function casts(): array
    {
        return [
            'fecha_apertura' => 'datetime',
            'fecha_cierre'   => 'datetime',
            'monto_inicial'  => 'decimal:2',
            'monto_final'    => 'decimal:2',
            'diferencia'     => 'decimal:2',
            'created_at'     => 'datetime',
        ];
    }

    // ─── Constantes ───────────────────────────────────────────────
    const ESTADO_ABIERTA   = 'abierta';
    const ESTADO_EN_CIERRE = 'en_cierre';
    const ESTADO_CERRADA   = 'cerrada';

    public static function estados(): array
    {
        return [
            self::ESTADO_ABIERTA   => 'Abierta',
            self::ESTADO_EN_CIERRE => 'En cierre',
            self::ESTADO_CERRADA   => 'Cerrada',
        ];
    }

    // ─── Helpers de caja del día ──────────────────────────────────

    /**
     * Devuelve la caja activa de hoy (abierta o en_cierre).
     * Si no existe, devuelve null.
     */
    public static function cajaDeHoy(): ?self
    {
        return static::whereDate('fecha_apertura', now()->toDateString())
            ->whereIn('estado', [self::ESTADO_ABIERTA, self::ESTADO_EN_CIERRE])
            ->latest('fecha_apertura')
            ->first();
    }

    /**
     * ¿Existe una caja abierta hoy?
     */
    public static function hayCajaAbiertaHoy(): bool
    {
        return static::cajaDeHoy() !== null;
    }

    /**
     * ¿Se puede registrar un pedido ahora?
     * Solo si la caja está en estado 'abierta' (no en_cierre ni cerrada).
     */
    public static function aceptaPedidos(): bool
    {
        $caja = static::cajaDeHoy();
        return $caja?->estado === self::ESTADO_ABIERTA;
    }

    /**
     * Cierra la caja del día: calcula diferencia y registra fecha.
     */
    public function cerrar(?float $montoFinalContado = null): void
    {
        $saldoEsperado = $this->saldo_esperado;
        $this->update([
            'estado'       => self::ESTADO_CERRADA,
            'fecha_cierre' => now(),
            'monto_final'  => $montoFinalContado,
            'diferencia'   => $montoFinalContado !== null
                ? round($montoFinalContado - $saldoEsperado, 2)
                : null,
        ]);
    }

    /**
     * Pone la caja en estado 'en_cierre' (bloquea nuevos pedidos).
     * Se llama a las 20:00 por el scheduler.
     */
    public function iniciarCierre(): void
    {
        $this->update(['estado' => self::ESTADO_EN_CIERRE]);
    }

    // ─── Accessors ────────────────────────────────────────────────

    public function getTotalIngresosAttribute(): float
    {
        return $this->movimientos()->where('tipo', 'ingreso')->sum('monto');
    }

    public function getTotalEgresosAttribute(): float
    {
        return $this->movimientos()->where('tipo', 'egreso')->sum('monto');
    }

    public function getSaldoEsperadoAttribute(): float
    {
        return floatval($this->monto_inicial)
            + $this->total_ingresos
            - $this->total_egresos;
    }

    /**
     * Total recaudado en pagos completados asociados a esta caja.
     * Esto es lo que ve el segundo cajero al iniciar turno.
     */
    public function getTotalRecaudadoAttribute(): float
    {
        return $this->pagos()
            ->where('estado', 'completado')
            ->sum('monto');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeAbierta($query)
    {
        return $query->where('estado', self::ESTADO_ABIERTA);
    }

    public function scopeDeHoy($query)
    {
        return $query->whereDate('fecha_apertura', now()->toDateString());
    }

    // ─── Relaciones ───────────────────────────────────────────────

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCaja::class, 'caja_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'caja_id');
    }
}
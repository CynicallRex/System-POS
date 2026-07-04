<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;

class Pedido extends Model
{
    use SoftDeletes;

    protected $table = 'pedidos';

    protected $fillable = [
        'daily_number',      // ← agregado: número visible del día
        'cliente_id',
        'nombre_cliente',
        'empleado_id',
        'tipo_pedido',
        'fecha_pedido',
        'total',
        'estado',
        'metodo_pago',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'total'        => 'decimal:2',
            'fecha_pedido' => 'datetime',
            'deleted_at'   => 'datetime',
        ];
    }

    // ─── Auto-asignación de daily_number al crear ─────────────────
    //
    // Se ejecuta ANTES de cada INSERT. Cuenta cuántos pedidos existen
    // hoy (incluyendo soft-deleted para no reutilizar números) y asigna
    // el siguiente. Así el cajero siempre ve #1, #2, #3... por día.

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $pedido) {
            $hoy = now()->toDateString(); // 'YYYY-MM-DD'

            $ultimoDelDia = static::withTrashed()
                ->whereDate('fecha_pedido', $hoy)
                ->max('daily_number');

            $pedido->daily_number = ($ultimoDelDia ?? 0) + 1;
        });
    }

    // ─── Constantes ───────────────────────────────────────────────

    const TIPO_ONLINE     = 'online';
    const TIPO_PRESENCIAL = 'presencial';

    const ESTADO_PENDIENTE  = 'pendiente';
    const ESTADO_PAGADO     = 'pagado';
    const ESTADO_COMPLETADO = 'completado';
    const ESTADO_CANCELADO  = 'cancelado';

    const METODO_EFECTIVO      = 'efectivo';
    const METODO_TARJETA       = 'tarjeta';
    const METODO_TRANSFERENCIA = 'transferencia';
    const METODO_MERCADOPAGO   = 'mercadopago';
    const METODO_PAYPAL        = 'paypal';
    const METODO_OTRO          = 'otro';

    public static function estados(): array
    {
        return [
            self::ESTADO_PENDIENTE  => 'Pendiente',
            self::ESTADO_PAGADO     => 'Pagado',
            self::ESTADO_COMPLETADO => 'Completado',
            self::ESTADO_CANCELADO  => 'Cancelado',
        ];
    }

    public static function metodosPago(): array
    {
        return [
            self::METODO_EFECTIVO      => 'Efectivo',
            self::METODO_TARJETA       => 'Tarjeta',
            self::METODO_TRANSFERENCIA => 'Transferencia',
            self::METODO_MERCADOPAGO   => 'MercadoPago',
            self::METODO_PAYPAL        => 'PayPal',
            self::METODO_OTRO          => 'Otro',
        ];
    }

    // ─── Scopes ───────────────────────────────────────────────────

    /**
     * Filtra pedidos del día actual.
     * Uso: Pedido::deHoy()->get()
     */
    public function scopeDeHoy(Builder $query): Builder
    {
        return $query->whereDate('fecha_pedido', now()->toDateString());
    }

    /**
     * Filtra pedidos de una fecha específica.
     * Uso: Pedido::deFecha('2026-06-11')->get()
     */
    public function scopeDeFecha(Builder $query, string $fecha): Builder
    {
        return $query->whereDate('fecha_pedido', $fecha);
    }

    // ─── Helpers ──────────────────────────────────────────────────

    /**
     * Etiqueta del número de pedido para mostrar en la tabla.
     * Hoy:         "#3"
     * Días previos: "12/06 · #3"
     */
    public function getLabelNumeroAttribute(): string
    {
        $esHoy = $this->fecha_pedido->isToday();

        if ($esHoy) {
            return "#{$this->daily_number}";
        }

        $fecha = $this->fecha_pedido->format('d/m');
        return "{$fecha} · #{$this->daily_number}";
    }

    // ─── Relaciones ───────────────────────────────────────────────

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id');
    }

    public function pago(): HasOne
    {
        return $this->hasOne(Pago::class, 'pedido_id');
    }
}
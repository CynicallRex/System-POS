<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Promocion extends Model
{
    protected $table = 'promociones';

    // ✅ Solo created_at — la tabla NO tiene updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'nombre',
        'descripcion',
        'tipo_descuento',
        'valor_descuento',
        'fecha_inicio',
        'fecha_fin',
        'es_activa',
        'aplica_a',
    ];

    protected function casts(): array
    {
        return [
            'valor_descuento' => 'decimal:2',
            'fecha_inicio'    => 'date',
            'fecha_fin'       => 'date',
            'es_activa'       => 'boolean',
            'created_at'      => 'datetime',
        ];
    }

    const TIPO_PORCENTAJE = 'porcentaje';
    const TIPO_MONTO_FIJO = 'monto_fijo';

    const APLICA_PRODUCTOS = 'productos';
    const APLICA_CABANAS   = 'cabañas';
    const APLICA_AMBOS     = 'ambos';

    public static function tiposDescuento(): array
    {
        return [
            self::TIPO_PORCENTAJE => 'Porcentaje (%)',
            self::TIPO_MONTO_FIJO => 'Monto Fijo (Bs.)',
        ];
    }

    public static function tiposAplica(): array
    {
        return [
            self::APLICA_PRODUCTOS => 'Productos específicos',
            self::APLICA_CABANAS   => 'Cabañas específicas',
            self::APLICA_AMBOS     => 'General (todos)',
        ];
    }

    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(
            Producto::class,
            'promociones_productos',
            'promocion_id',
            'producto_id'
        );
    }

    public function cabanas(): BelongsToMany
    {
        return $this->belongsToMany(
            Cabana::class,
            'promociones_cabanas',
            'promocion_id',
            'cabaña_id'
        );
    }

    public function scopeActivas($query)
    {
        return $query->where('es_activa', true)
            ->where(fn ($q) =>
                $q->whereNull('fecha_inicio')
                  ->orWhere('fecha_inicio', '<=', Carbon::today())
            )
            ->where(fn ($q) =>
                $q->whereNull('fecha_fin')
                  ->orWhere('fecha_fin', '>=', Carbon::today())
            );
    }

    public function estaVigente(): bool
    {
        if (!$this->es_activa) return false;
        $hoy = Carbon::today();
        if ($this->fecha_inicio && $this->fecha_inicio->gt($hoy)) return false;
        if ($this->fecha_fin && $this->fecha_fin->lt($hoy)) return false;
        return true;
    }

    public function aplicarA(float $precio): float
    {
        if ($this->tipo_descuento === self::TIPO_PORCENTAJE) {
            return round($precio * (1 - $this->valor_descuento / 100), 2);
        }
        return round(max(0, $precio - $this->valor_descuento), 2);
    }

    public function getDescripcionDescuentoAttribute(): string
    {
        return $this->tipo_descuento === self::TIPO_PORCENTAJE
            ? "{$this->valor_descuento}% de descuento"
            : "Bs. {$this->valor_descuento} de descuento";
    }

    public static function buscarParaProducto(int $productoId): ?self
    {
        $especifica = self::activas()
            ->whereIn('aplica_a', [self::APLICA_PRODUCTOS, self::APLICA_AMBOS])
            ->whereHas('productos', fn ($q) => $q->where('producto_id', $productoId))
            ->orderByDesc('valor_descuento')
            ->first();

        if ($especifica) return $especifica;

        return self::activas()
            ->where('aplica_a', self::APLICA_AMBOS)
            ->doesntHave('productos')
            ->orderByDesc('valor_descuento')
            ->first();
    }

    public static function buscarParaCabana(int $cabanaId): ?self
    {
        $especifica = self::activas()
            ->whereIn('aplica_a', [self::APLICA_CABANAS, self::APLICA_AMBOS])
            ->whereHas('cabanas', fn ($q) => $q->where('cabaña_id', $cabanaId))
            ->orderByDesc('valor_descuento')
            ->first();

        if ($especifica) return $especifica;

        return self::activas()
            ->where('aplica_a', self::APLICA_AMBOS)
            ->doesntHave('cabanas')
            ->orderByDesc('valor_descuento')
            ->first();
    }
}
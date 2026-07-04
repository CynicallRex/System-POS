<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Producto extends Model
{
    use SoftDeletes;

    protected $table = 'productos';

    protected $fillable = [
        'categoria_id',
        'nombre',
        'descripcion',
        'precio',
        'stock_actual',
        'es_activo',
        'url_imagen',
    ];

    protected function casts(): array
    {
        return [
            'precio'      => 'decimal:2',
            'stock_actual' => 'integer',
            'es_activo'   => 'boolean',
            'deleted_at'  => 'datetime',
        ];
    }

    // ─── Relaciones ───────────────────────────────────────────────

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProducto::class, 'categoria_id');
    }

    public function movimientosStock(): HasMany
    {
        return $this->hasMany(MovimientoStock::class, 'producto_id');
    }

    public function detallesPedidos(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'producto_id');
    }

    public function promociones(): BelongsToMany
    {
        return $this->belongsToMany(
            Promocion::class,
            'promociones_productos',
            'producto_id',
            'promocion_id'
        );
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeActivos($query)
    {
        return $query->where('es_activo', true);
    }

    public function scopeSinStock($query)
    {
        return $query->where('stock_actual', '<=', 0);
    }
}
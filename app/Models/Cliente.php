<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use SoftDeletes;

    protected $table = 'clientes';

    protected $fillable = [
        'nombre_completo',
        'email',
        'telefono',
        'direccion',
        'puntos_fidelidad',
    ];

    protected function casts(): array
    {
        return [
            'puntos_fidelidad' => 'integer',
            'deleted_at'       => 'datetime',
        ];
    }

    // ─── Relaciones ───────────────────────────────────────────────

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'cliente_id');
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'cliente_id');
    }

    public function usuario(): HasMany
    {
        return $this->hasMany(User::class, 'cliente_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeConPuntos($query)
    {
        return $query->where('puntos_fidelidad', '>', 0);
    }

    // ─── Helpers ──────────────────────────────────────────────────

    public function getTotalReservasAttribute(): int
    {
        return $this->reservas()->count();
    }
}
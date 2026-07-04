<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empleado extends Model
{
    use SoftDeletes;

    protected $table = 'empleados';

    protected $fillable = [
        'nombre_completo',
        'email',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo'     => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    // ─── Relaciones ───────────────────────────────────────────────

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'empleado_id');
    }

    public function usuario(): HasMany
    {
        return $this->hasMany(User::class, 'empleado_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}
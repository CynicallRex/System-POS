<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cabana extends Model
{
    use SoftDeletes;

    protected $table = 'cabanas';

    protected $fillable = [
        'nombre',
        'descripcion',
        'capacidad',
        'num_cuartos',
        'num_banos',
        'precio_noche',
        'amenities',
        'url_imagen',
        'estado_actual',
    ];

    protected function casts(): array
    {
        return [
            'precio_noche' => 'decimal:2',
            'capacidad'    => 'integer',
            'num_cuartos'  => 'integer',
            'num_banos'    => 'integer',
            'deleted_at'   => 'datetime',
        ];
    }

    const ESTADO_DISPONIBLE       = 'disponible';
    const ESTADO_MANTENIMIENTO    = 'mantenimiento';
    const ESTADO_FUERA_DE_SERVICIO = 'fuera_de_servicio';

    public static function estados(): array
    {
        return [
            self::ESTADO_DISPONIBLE        => 'Disponible',
            self::ESTADO_MANTENIMIENTO     => 'Mantenimiento',
            self::ESTADO_FUERA_DE_SERVICIO => 'Fuera de Servicio',
        ];
    }

    public static function coloresEstado(): array
    {
        return [
            self::ESTADO_DISPONIBLE        => 'success',
            self::ESTADO_MANTENIMIENTO     => 'warning',
            self::ESTADO_FUERA_DE_SERVICIO => 'danger',
        ];
    }

    // ─── Relaciones ───────────────────────────────────────────────

    public function imagenes(): HasMany
    {
        return $this->hasMany(CabanaImagen::class, 'cabana_id')->orderBy('orden');
    }

    public function imagenPortada(): HasMany
    {
        return $this->hasMany(CabanaImagen::class, 'cabana_id')->where('es_portada', true);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'cabana_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────

    public function scopeDisponibles($query)
    {
        return $query->where('estado_actual', self::ESTADO_DISPONIBLE);
    }
}
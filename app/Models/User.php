<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, HasRoles;

    protected $table = 'usuarios';

    protected $fillable = [
        'name',
        'email',
        'password',
        'cliente_id',
        'empleado_id',
        'bloqueado',
        'intentos_fallidos',
        'ultimo_login',
        'remember_token',
    ];

    protected $hidden = [
        'password',
        'reset_token',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password'           => 'hashed',
            'bloqueado'          => 'boolean',
            'ultimo_login'       => 'datetime',
            'fecha_bloqueo'      => 'datetime',
            'reset_token_expira' => 'datetime',
            'deleted_at'         => 'datetime',
        ];
    }

    // ─── Helpers de rol ───────────────────────────────────────────

    public function esJefe(): bool
    {
        return $this->hasRole('Jefe');
    }

    public function esAdmin(): bool
    {
        return $this->hasRole('Admin');
    }

    public function esCajero(): bool
    {
        return $this->hasRole('Cajero');
    }

    public function esJefeOAdmin(): bool
    {
        return $this->hasAnyRole(['Jefe', 'Admin']);
    }

    // ─── Relaciones ───────────────────────────────────────────────

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }
}
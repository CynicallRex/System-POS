<?php

namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $table = 'roles';

    // Tu tabla usa 'nombre' pero Spatie necesita 'name'
    // Mapeamos con accessor/mutator para compatibilidad total
    public function getNameAttribute(): string
    {
        return $this->attributes['nombre'] ?? $this->attributes['name'] ?? '';
    }

    public function setNameAttribute(string $value): void
    {
        $this->attributes['nombre'] = $value;
    }

    // Spatie busca por 'name' en queries — sobreescribimos findByName
    public static function findByName(string $name, ?string $guardName = null): static
    {
        $guardName = $guardName ?? config('auth.defaults.guard');
        return static::where('nombre', $name)
            ->where('guard_name', $guardName)
            ->firstOrFail();
    }
}
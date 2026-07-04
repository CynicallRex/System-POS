<?php

namespace App\Filament\Traits;

use Illuminate\Support\Facades\Auth;

/**
 * Trait para controlar permisos en Resources de Filament
 * según el rol del usuario autenticado.
 *
 * Uso: agregar `use HasRolePermissions;` en cada Resource.
 *
 * Roles:
 *   Jefe   → acceso total (ver, crear, editar, eliminar)
 *   Admin  → ver, crear, editar — NO eliminar, NO config del sistema
 *   Cajero → solo recursos permitidos (Pedidos, Caja, Pagos)
 */
trait HasRolePermissions
{
    // ── Ver el listado del resource en el sidebar y en la tabla ──

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        if (!$user) return false;

        // Cajero solo ve los recursos que tienen $cajeroAccess = true
        if ($user->esCajero()) {
            return static::$cajeroAccess ?? false;
        }

        return true; // Jefe y Admin ven todo
    }

    // ── Ver un registro individual ────────────────────────────────

    public static function canView($record): bool
    {
        $user = Auth::user();
        if (!$user) return false;

        if ($user->esCajero()) {
            return static::$cajeroAccess ?? false;
        }

        return true;
    }

    // ── Crear ─────────────────────────────────────────────────────

    public static function canCreate(): bool
    {
        $user = Auth::user();
        if (!$user) return false;

        if ($user->esCajero()) {
            return static::$cajeroCanCreate ?? false;
        }

        return true; // Jefe y Admin pueden crear en todo
    }

    // ── Editar ────────────────────────────────────────────────────

    public static function canEdit($record): bool
    {
        $user = Auth::user();
        if (!$user) return false;

        if ($user->esCajero()) {
            return static::$cajeroCanEdit ?? false;
        }

        return true; // Jefe y Admin pueden editar todo
    }

    // ── Eliminar ──────────────────────────────────────────────────

    public static function canDelete($record): bool
    {
        $user = Auth::user();
        if (!$user) return false;

        // Solo Jefe puede eliminar cualquier cosa
        if ($user->esJefe()) return true;

        // Admin puede eliminar solo Productos y Categorías
        if ($user->esAdmin()) {
            return in_array(static::class, static::$adminCanDelete ?? []);
        }

        return false; // Cajero nunca elimina
    }

    public static function canDeleteAny(): bool
    {
        return static::canDelete(null);
    }

    public static function canForceDelete($record): bool
    {
        return Auth::user()?->esJefe() ?? false;
    }

    public static function canForceDeleteAny(): bool
    {
        return Auth::user()?->esJefe() ?? false;
    }

    public static function canRestore($record): bool
    {
        return Auth::user()?->esJefe() ?? false;
    }

    public static function canRestoreAny(): bool
    {
        return Auth::user()?->esJefe() ?? false;
    }
}
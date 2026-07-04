<?php

namespace App\Filament\Resources\ProductoResource\Pages;

use App\Filament\Resources\ProductoResource;
use App\Models\Producto;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProductos extends ListRecords
{
    protected static string $resource = ProductoResource::class;

    // ── Vista Blade custom ──────────────────────────────────────
    // Descomenta si creas el blade en:
    // resources/views/filament/resources/producto-resource/pages/list-productos.blade.php
    // protected static string $view = 'filament.resources.producto-resource.pages.list-productos';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nuevo Producto')
                ->icon('heroicon-o-plus-circle')
                ->color('warning'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos')
                ->icon('heroicon-o-squares-2x2')
                ->badge(Producto::withTrashed()->count()),

            'activos' => Tab::make('Activos')
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('es_activo', true))
                ->badge(Producto::where('es_activo', true)->count())
                ->badgeColor('success'),

            'sin_stock' => Tab::make('Sin Stock')
                ->icon('heroicon-o-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('stock_actual', '<=', 0))
                ->badge(Producto::where('stock_actual', '<=', 0)->count())
                ->badgeColor('danger'),

            'eliminados' => Tab::make('Eliminados')
                ->icon('heroicon-o-trash')
                ->modifyQueryUsing(fn (Builder $q) => $q->onlyTrashed())
                ->badge(Producto::onlyTrashed()->count())
                ->badgeColor('gray'),
        ];
    }

    /**
     * Subtítulo decorativo bajo el heading principal.
     * Filament lo muestra automáticamente si existe.
     */
    public function getSubheading(): ?string
    {
        $total  = Producto::count();
        $activos = Producto::where('es_activo', true)->count();
        return "{$activos} activos de {$total} productos registrados";
    }
}
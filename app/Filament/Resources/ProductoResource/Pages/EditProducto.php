<?php

namespace App\Filament\Resources\ProductoResource\Pages;

use App\Filament\Resources\ProductoResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProducto extends EditRecord
{
    protected static string $resource = ProductoResource::class;

    public function getSubheading(): ?string
    {
        return 'Modifica los datos del producto. Los cambios se guardan inmediatamente.';
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->icon('heroicon-o-eye')
                ->color('gray'),
            DeleteAction::make()
                ->icon('heroicon-o-trash')
                ->requiresConfirmation(),
            RestoreAction::make()
                ->icon('heroicon-o-arrow-uturn-left'),
            ForceDeleteAction::make()
                ->icon('heroicon-o-fire'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Producto actualizado exitosamente';
    }
}
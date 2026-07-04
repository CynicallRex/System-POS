<?php
namespace App\Filament\Resources\CategoriaProductoResource\Pages;
use App\Filament\Resources\CategoriaProductoResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
class EditCategoriaProducto extends EditRecord
{
    protected static string $resource = CategoriaProductoResource::class;
    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
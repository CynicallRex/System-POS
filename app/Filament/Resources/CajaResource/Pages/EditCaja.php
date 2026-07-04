<?php
namespace App\Filament\Resources\CajaResource\Pages;
use App\Filament\Resources\CajaResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
class EditCaja extends EditRecord
{
    protected static string $resource = CajaResource::class;
    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
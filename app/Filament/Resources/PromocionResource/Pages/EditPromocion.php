<?php
namespace App\Filament\Resources\PromocionResource\Pages;
use App\Filament\Resources\PromocionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
class EditPromocion extends EditRecord
{
    protected static string $resource = PromocionResource::class;
    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
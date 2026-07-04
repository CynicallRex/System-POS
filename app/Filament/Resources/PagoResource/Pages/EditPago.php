<?php
namespace App\Filament\Resources\PagoResource\Pages;
use App\Filament\Resources\PagoResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
class EditPago extends EditRecord
{
    protected static string $resource = PagoResource::class;
    protected function getHeaderActions(): array
    {
        return [ViewAction::make(), DeleteAction::make()];
    }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['origen_tipo'] = $this->record->pedido_id ? 'pedido' : 'reserva';
        return $data;
    }
}
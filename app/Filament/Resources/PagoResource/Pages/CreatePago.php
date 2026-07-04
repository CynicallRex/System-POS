<?php
namespace App\Filament\Resources\PagoResource\Pages;
use App\Filament\Resources\PagoResource;
use App\Models\Pedido;
use App\Models\Reserva;
use Filament\Resources\Pages\CreateRecord;
class CreatePago extends CreateRecord
{
    protected static string $resource = PagoResource::class;
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Quitar campo virtual
        unset($data['origen_tipo']);
        unset($data['cambio_calculado']);

        // Actualizar estado del pedido o reserva al pagar
        if (!empty($data['pedido_id']) && $data['estado'] === 'completado') {
            Pedido::where('id', $data['pedido_id'])->update(['estado' => 'pagado']);
        }
        if (!empty($data['reserva_id']) && $data['estado'] === 'completado') {
            Reserva::where('id', $data['reserva_id'])->update(['estado' => 'confirmada']);
        }

        return $data;
    }
}
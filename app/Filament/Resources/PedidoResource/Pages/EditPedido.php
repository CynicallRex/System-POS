<?php
namespace App\Filament\Resources\PedidoResource\Pages;
use App\Filament\Resources\PedidoResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
class EditPedido extends EditRecord
{
    protected static string $resource = PedidoResource::class;
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    // Al editar solo se permite cambiar estado, método de pago y notas
    // Los detalles son de solo lectura para no romper el stock
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['detalles'] = $this->record->detalles->map(fn ($d) => [
            'producto_id'     => $d->producto_id,
            'precio_unitario' => $d->precio_unitario,
            'cantidad'        => $d->cantidad,
            'subtotal_display' => number_format($d->subtotal, 2),
        ])->toArray();
        return $data;
    }
}
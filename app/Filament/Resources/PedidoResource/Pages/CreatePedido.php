<?php
namespace App\Filament\Resources\PedidoResource\Pages;

use App\Filament\Resources\PedidoResource;
use App\Models\DetallePedido;
use App\Models\Pago;
use App\Models\Producto;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\QueryException;

class CreatePedido extends CreateRecord
{
    protected static string $resource = PedidoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        unset($data['nombre_cliente_tipo'], $data['cambio_display']);

        $total = 0;
        foreach ($data['detalles'] ?? [] as $d) {
            $total += floatval($d['precio_unitario'] ?? 0) * intval($d['cantidad'] ?? 1);
        }
        $data['total']       = $total;
        $data['tipo_pedido'] = 'presencial';
        $data['estado']      = !empty($data['metodo_pago']) ? 'pagado' : 'pendiente';

        return $data;
    }

    protected function afterCreate(): void
    {
        $detalles = $this->data['detalles'] ?? [];

        try {
            foreach ($detalles as $detalle) {
                if (empty($detalle['producto_id'])) continue;
                $producto = Producto::find($detalle['producto_id']);
                if (!$producto) continue;

                DetallePedido::create([
                    'pedido_id'       => $this->record->id,
                    'producto_id'     => $detalle['producto_id'],
                    'cantidad'        => intval($detalle['cantidad']),
                    'precio_unitario' => floatval($detalle['precio_unitario']),
                    'descuento'       => floatval($detalle['descuento'] ?? 0),
                    'promocion_id'    => $detalle['promocion_id'] ?? null,
                ]);
            }

            // Registrar pago si hay método
            if (!empty($this->data['metodo_pago'])) {
                $cambio = max(0,
                    floatval($this->data['monto_recibido'] ?? 0) - floatval($this->record->total)
                );
                Pago::create([
                    'pedido_id'      => $this->record->id,
                    'cliente_id'     => $this->record->cliente_id,
                    'caja_id'        => $this->data['caja_id'] ?? null,
                    'monto'          => $this->record->total,
                    'monto_recibido' => $this->data['monto_recibido'] ?? null,
                    'cambio'         => $cambio ?: null,
                    'metodo'         => $this->data['metodo_pago'],
                    'estado'         => 'completado',
                    'transaction_id' => $this->data['transaction_id'] ?? null,
                    'fecha_pago'     => now(),
                ]);
            }

        } catch (QueryException $e) {
            $this->record->forceDelete();
            Notification::make()
                ->title('Error de stock')
                ->body('Uno o más productos no tienen stock suficiente.')
                ->danger()
                ->send();
        }
    }
}
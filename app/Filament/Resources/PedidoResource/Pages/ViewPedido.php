<?php
namespace App\Filament\Resources\PedidoResource\Pages;
use App\Filament\Resources\PedidoResource;
use App\Models\Pedido;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;
class ViewPedido extends ViewRecord
{
    protected static string $resource = PedidoResource::class;
    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Datos del Pedido')
                ->schema([
                    Grid::make(4)->schema([
                        TextEntry::make('tipo_pedido')->label('Tipo')
                            ->badge()
                            ->color(fn (string $state) => $state === 'online' ? 'info' : 'gray')
                            ->formatStateUsing(fn (string $state) => ucfirst($state)),
                        TextEntry::make('fecha_pedido')->label('Fecha')->dateTime('d/m/Y H:i'),
                        TextEntry::make('empleado.nombre_completo')->label('Cajero')->placeholder('—'),
                        TextEntry::make('estado')->label('Estado')
                            ->badge()
                            ->color(fn (string $state) => match ($state) {
                                'pendiente' => 'warning', 'pagado' => 'success',
                                'completado' => 'info', 'cancelado' => 'danger', default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state) => Pedido::estados()[$state] ?? $state),
                    ]),
                    Grid::make(2)->schema([
                        TextEntry::make('cliente_nombre')
                            ->label('Cliente')
                            ->getStateUsing(fn (Pedido $record): string =>
                                $record->cliente?->nombre_completo ?? $record->nombre_cliente ?? '—'
                            ),
                        TextEntry::make('metodo_pago')->label('Método de Pago')
                            ->placeholder('—')
                            ->formatStateUsing(fn (?string $state) =>
                                $state ? (Pedido::metodosPago()[$state] ?? $state) : '—'
                            ),
                    ]),
                ]),

            Section::make('Productos')
                ->schema([
                    RepeatableEntry::make('detalles')
                        ->label('')
                        ->schema([
                            TextEntry::make('producto.nombre')->label('Producto'),
                            TextEntry::make('cantidad')->label('Cantidad')->suffix(' u.'),
                            TextEntry::make('precio_unitario')->label('Precio Unit.')->money('BOB'),
                            TextEntry::make('subtotal')->label('Subtotal')->money('BOB')->weight('bold'),
                        ])
                        ->columns(4),
                ]),

            Section::make('Totales')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('total')->label('Total')->money('BOB')
                            ->weight('bold')->color('success'),
                        TextEntry::make('notas')->label('Notas')->placeholder('—'),
                    ]),
                ]),
        ]);
    }
}
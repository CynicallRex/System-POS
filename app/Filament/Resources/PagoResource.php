<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PagoResource\Pages;
use App\Models\Pago;
use Filament\Forms\Form;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;

class PagoResource extends Resource
{
    protected static ?string $model            = Pago::class;
    protected static ?string $navigationIcon   = 'heroicon-o-credit-card';
    protected static ?string $navigationLabel  = 'Pagos';
    protected static ?string $modelLabel       = 'Pago';
    protected static ?string $pluralModelLabel = 'Pagos';
    protected static ?int    $navigationSort   = 2;
    protected static ?string $navigationGroup  = 'Cafetería';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    // ─── Colores por método de pago ───────────────────────────────
    private static function colorMetodo(string $metodo): string
    {
        return match ($metodo) {
            'efectivo'      => 'success',   // verde
            'mercadopago'   => 'info',       // azul
            'tarjeta'       => 'warning',    // morado → warning en Filament
            'transferencia' => 'gray',
            'paypal'        => 'info',
            default         => 'gray',
        };
    }

    // ─── INFOLIST ─────────────────────────────────────────────────

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Detalle del Pago')
                ->schema([
                    Grid::make(4)->schema([
                        TextEntry::make('origen')
                            ->label('Origen')
                            ->getStateUsing(fn (Pago $record): string =>
                                $record->pedido_id
                                    ? "Pedido #{$record->pedido_id}"
                                    : ($record->reserva_id ? "Reserva #{$record->reserva_id}" : '—')
                            )
                            ->badge()
                            ->color(fn (Pago $record): string =>
                                $record->pedido_id ? 'info' : 'warning'
                            ),

                        TextEntry::make('nombre_cliente')
                            ->label('Cliente')
                            ->getStateUsing(fn (Pago $record): string =>
                                $record->cliente?->nombre_completo
                                    ?? $record->pedido?->nombre_cliente
                                    ?? '—'
                            ),

                        TextEntry::make('fecha_pago')
                            ->label('Fecha')->dateTime('d/m/Y H:i'),

                        TextEntry::make('estado')->label('Estado')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'pendiente'   => 'warning',
                                'completado'  => 'success',
                                'fallido'     => 'danger',
                                'reembolsado' => 'info',
                                default       => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string =>
                                Pago::estados()[$state] ?? $state
                            ),
                    ]),

                    Grid::make(4)->schema([
                        TextEntry::make('monto')
                            ->label('Monto')->money('BOB')->weight('bold')->color('success'),

                        TextEntry::make('metodo')->label('Método')
                            ->badge()
                            ->color(fn (string $state): string => self::colorMetodo($state))
                            ->formatStateUsing(fn (string $state): string =>
                                Pago::metodos()[$state] ?? $state
                            ),

                        TextEntry::make('monto_recibido')
                            ->label('Recibido (efectivo)')->money('BOB')->placeholder('—'),

                        TextEntry::make('cambio')
                            ->label('Cambio Devuelto')->money('BOB')->placeholder('—')
                            ->color('warning'),
                    ]),

                    Grid::make(3)->schema([
                        TextEntry::make('ganancia_neta')
                            ->label('Ganancia Neta')
                            ->getStateUsing(fn (Pago $record): string =>
                                'Bs. ' . number_format(
                                    $record->metodo === 'efectivo'
                                        ? floatval($record->monto_recibido) - floatval($record->cambio)
                                        : floatval($record->monto),
                                    2
                                )
                            )
                            ->weight('bold')->color('success'),

                        TextEntry::make('transaction_id')
                            ->label('ID Transacción')->placeholder('—'),

                        TextEntry::make('caja.id')->label('Caja')
                            ->formatStateUsing(fn (?string $state): string =>
                                $state ? "Caja #{$state}" : '—'
                            )
                            ->placeholder('—'),
                    ]),

                    TextEntry::make('notas')->label('Notas')
                        ->placeholder('—')->columnSpanFull(),
                ]),
        ]);
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable()->width(60),

                TextColumn::make('origen')
                    ->label('Origen')
                    ->getStateUsing(fn (Pago $record): string =>
                        $record->pedido_id
                            ? "Pedido #{$record->pedido_id}"
                            : ($record->reserva_id ? "Reserva #{$record->reserva_id}" : '—')
                    )
                    ->badge()
                    ->color(fn (Pago $record): string =>
                        $record->pedido_id ? 'info' : 'warning'
                    ),

                // ✅ Nombre inteligente — registrado o nombre ocasional
                TextColumn::make('nombre_cliente')
                    ->label('Cliente')
                    ->getStateUsing(fn (Pago $record): string =>
                        $record->cliente?->nombre_completo
                            ?? $record->pedido?->nombre_cliente
                            ?? '—'
                    )
                    ->searchable(query: fn (Builder $query, string $search) =>
                        $query->whereHas('cliente', fn ($q) =>
                            $q->where('nombre_completo', 'like', "%{$search}%")
                        )->orWhereHas('pedido', fn ($q) =>
                            $q->where('nombre_cliente', 'like', "%{$search}%")
                        )
                    ),

                TextColumn::make('monto')->label('Monto')->money('BOB')->sortable(),

                TextColumn::make('cambio')
                    ->label('Cambio')
                    ->money('BOB')
                    ->placeholder('—')
                    ->color('warning'),

                // ✅ Badge con colores distintos por método
                TextColumn::make('metodo')
                    ->label('Método')
                    ->badge()
                    ->color(fn (string $state): string => self::colorMetodo($state))
                    ->formatStateUsing(fn (string $state): string =>
                        Pago::metodos()[$state] ?? $state
                    ),

                TextColumn::make('estado')->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pendiente'   => 'warning',
                        'completado'  => 'success',
                        'fallido'     => 'danger',
                        'reembolsado' => 'info',
                        default       => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string =>
                        Pago::estados()[$state] ?? $state
                    ),

                TextColumn::make('fecha_pago')
                    ->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('metodo')->label('Método')->options(Pago::metodos()),
                SelectFilter::make('estado')->label('Estado')->options(Pago::estados()),

                // ✅ Filtro por rango de fechas en la tabla
                Filter::make('fecha_rango')
                    ->label('Rango de Fechas')
                    ->form([
                        DatePicker::make('desde')
                            ->label('Desde')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('hasta')
                            ->label('Hasta')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['desde'], fn ($q) =>
                                $q->whereDate('fecha_pago', '>=', $data['desde'])
                            )
                            ->when($data['hasta'], fn ($q) =>
                                $q->whereDate('fecha_pago', '<=', $data['hasta'])
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['desde'] ?? null) {
                            $indicators[] = 'Desde: ' . $data['desde'];
                        }
                        if ($data['hasta'] ?? null) {
                            $indicators[] = 'Hasta: ' . $data['hasta'];
                        }
                        return $indicators;
                    }),
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->defaultSort('fecha_pago', 'desc')
            ->striped();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPagos::route('/'),
            'view'  => Pages\ViewPago::route('/{record}'),
        ];
    }
}
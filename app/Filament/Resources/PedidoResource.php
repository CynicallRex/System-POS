<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PedidoResource\Pages;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Producto;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PedidoResource extends Resource
{
    protected static ?string $model            = Pedido::class;
    protected static ?string $navigationIcon   = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel  = 'Pedidos';
    protected static ?string $modelLabel       = 'Pedido';
    protected static ?string $pluralModelLabel = 'Pedidos';
    protected static ?int    $navigationSort   = 1;
    protected static ?string $navigationGroup  = 'Cafetería';

    public static function form(Form $form): Form
    {
        return $form->schema([

            Section::make('Datos del Cliente')
                ->schema([
                    Select::make('nombre_cliente_tipo')
                        ->label('Tipo de Cliente')
                        ->options([
                            'registrado' => 'Cliente registrado',
                            'ocasional'  => 'Cliente ocasional (sin cuenta)',
                        ])
                        ->default('ocasional')
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (Set $set) {
                            $set('cliente_id', null);
                            $set('nombre_cliente', null);
                        }),

                    Select::make('cliente_id')
                        ->label('Cliente registrado')
                        ->options(Cliente::orderBy('nombre_completo')->pluck('nombre_completo', 'id'))
                        ->searchable()
                        ->preload()
                        ->visible(fn (Get $get) => $get('nombre_cliente_tipo') === 'registrado')
                        ->required(fn (Get $get) => $get('nombre_cliente_tipo') === 'registrado'),

                    TextInput::make('nombre_cliente')
                        ->label('Nombre del cliente')
                        ->maxLength(200)
                        ->placeholder('Ej: Juan Pérez')
                        ->visible(fn (Get $get) => $get('nombre_cliente_tipo') === 'ocasional')
                        ->required(fn (Get $get) => $get('nombre_cliente_tipo') === 'ocasional'),

                    Select::make('empleado_id')
                        ->label('Cajero / Empleado')
                        ->options(
                            Empleado::where('activo', true)
                                ->orderBy('nombre_completo')
                                ->pluck('nombre_completo', 'id')
                        )
                        ->searchable()
                        ->preload()
                        ->nullable(),
                ])
                ->columns(2),

            Section::make('🛒 Productos del Pedido')
                ->description('Solo productos activos con stock disponible.')
                ->schema([
                    Repeater::make('detalles')
                        ->label('')
                        ->schema([
                            Select::make('producto_id')
                                ->label('Producto')
                                ->options(function () {
                                    return Producto::with('categoria')
                                        ->where('es_activo', true)
                                        ->where('stock_actual', '>', 0)
                                        ->orderBy('nombre')
                                        ->get()
                                        ->mapWithKeys(fn ($p) => [
                                            $p->id => "[{$p->categoria->nombre}] {$p->nombre} — Stock: {$p->stock_actual}"
                                        ]);
                                })
                                ->searchable()
                                ->required()
                                ->live()
                                ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                    if (!$state) {
                                        $set('precio_unitario', null);
                                        $set('precio_original', null);
                                        $set('promocion_id', null);
                                        $set('descuento', 0);
                                        $set('tiene_promo', false);
                                        $set('promo_label', null);
                                        $set('subtotal_display', null);
                                        return;
                                    }
                                    $producto = Producto::find($state);
                                    if (!$producto) return;

                                    $promo = \App\Models\Promocion::buscarParaProducto($state);
                                    $precioFinal = $promo
                                        ? $promo->aplicarA(floatval($producto->precio))
                                        : floatval($producto->precio);
                                    $descuento = $promo
                                        ? round(floatval($producto->precio) - $precioFinal, 2)
                                        : 0;

                                    $set('precio_original', $producto->precio);
                                    $set('precio_unitario', $precioFinal);
                                    $set('descuento', $descuento);
                                    $set('promocion_id', $promo?->id);
                                    $set('tiene_promo', $promo !== null);
                                    $set('promo_label', $promo
                                        ? "🏷️ {$promo->nombre}: {$promo->descripcion_descuento}"
                                        : null
                                    );
                                    $cantidad = $get('cantidad') ?? 1;
                                    $set('subtotal_display', number_format($precioFinal * $cantidad, 2));
                                })
                                ->columnSpan(3),

                            TextInput::make('precio_original')
                                ->label('Precio Original')
                                ->numeric()->prefix('Bs.')->readOnly()
                                ->visible(fn (Get $get): bool => (bool) $get('tiene_promo'))
                                ->columnSpan(1),

                            TextInput::make('precio_unitario')
                                ->label(fn (Get $get): string =>
                                    $get('tiene_promo') ? 'Precio c/Descuento' : 'Precio Unit.'
                                )
                                ->numeric()->prefix('Bs.')->required()
                                ->live()
                                ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                    $cantidad = $get('cantidad') ?? 1;
                                    $set('subtotal_display', number_format(floatval($state) * $cantidad, 2));
                                    $original = floatval($get('precio_original') ?? 0);
                                    if ($original > 0) {
                                        $set('descuento', round(max(0, $original - floatval($state)), 2));
                                    }
                                })
                                ->columnSpan(fn (Get $get): int => $get('tiene_promo') ? 1 : 2),

                            TextInput::make('cantidad')
                                ->label('Cantidad')->numeric()->default(1)
                                ->minValue(1)->maxValue(99)->required()
                                ->live()
                                ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                    $precio = $get('precio_unitario') ?? 0;
                                    $set('subtotal_display', number_format(floatval($precio) * ($state ?? 1), 2));
                                })
                                ->columnSpan(1),

                            TextInput::make('subtotal_display')
                                ->label('Subtotal')->prefix('Bs.')->readOnly()->columnSpan(1),

                            TextInput::make('descuento')->hidden()->default(0),
                            TextInput::make('promocion_id')->hidden(),
                            TextInput::make('tiene_promo')->hidden()->default(false),

                            Placeholder::make('promo_label')
                                ->label('')
                                ->content(fn (Get $get): string => $get('promo_label') ?? '')
                                ->visible(fn (Get $get): bool => (bool) $get('tiene_promo'))
                                ->columnSpanFull(),
                        ])
                        ->columns(6)
                        ->addActionLabel('+ Agregar producto')
                        ->reorderable(false)
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcularTotal($get, $set))
                        ->deleteAction(fn ($action) => $action->after(
                            fn (Get $get, Set $set) => self::recalcularTotal($get, $set)
                        ))
                        ->defaultItems(1)
                        ->minItems(1),
                ]),

            Section::make('💰 Pago')
                ->schema([
                    Placeholder::make('total_display')
                        ->label('Total del Pedido')
                        ->content(fn (Get $get): string => 'Bs. ' . number_format(self::calcularTotal($get), 2))
                        ->columnSpan(1),

                    TextInput::make('total')
                        ->label('Total (guardado)')->numeric()->prefix('Bs.')
                        ->readOnly()->default(0)->columnSpan(1),

                    Select::make('metodo_pago')
                        ->label('Método de Pago')
                        ->options(Pedido::metodosPago())
                        ->native(false)->live()->nullable()
                        ->placeholder('Sin pago por ahora')
                        ->helperText('Si seleccionas método → pedido queda como Pagado')
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcularTotal($get, $set))
                        ->columnSpan(2),

                    Select::make('caja_id')
                        ->label('Caja')
                        ->options(function (): array {
                            return Caja::where('estado', 'abierta')
                                ->with('empleado')->get()
                                ->mapWithKeys(fn ($c) => [
                                    $c->id => "Caja #{$c->id} — {$c->empleado->nombre_completo}"
                                ])->toArray();
                        })
                        ->nullable()
                        ->visible(fn (Get $get) => $get('metodo_pago') === 'efectivo')
                        ->columnSpan(2),

                    TextInput::make('transaction_id')
                        ->label('ID de Transacción')->maxLength(100)
                        ->placeholder('Para pagos digitales')->nullable()
                        ->visible(fn (Get $get) => in_array(
                            $get('metodo_pago'), ['tarjeta', 'transferencia', 'mercadopago', 'paypal']
                        ))
                        ->columnSpan(2),

                    TextInput::make('monto_recibido')
                        ->label('Monto Recibido')->numeric()->prefix('Bs.')->minValue(0)
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcularCambio($get, $set))
                        ->visible(fn (Get $get) => $get('metodo_pago') === 'efectivo')
                        ->columnSpan(1),

                    Placeholder::make('cambio_display')
                        ->label('Cambio a Devolver')
                        ->content(function (Get $get): string {
                            $recibido = floatval($get('monto_recibido') ?? 0);
                            $total    = self::calcularTotal($get);
                            return 'Bs. ' . number_format(max(0, $recibido - $total), 2);
                        })
                        ->visible(fn (Get $get) => $get('metodo_pago') === 'efectivo')
                        ->columnSpan(1),

                    TextInput::make('cambio')
                        ->label('Cambio (guardado)')->numeric()->prefix('Bs.')
                        ->readOnly()->nullable()
                        ->visible(fn (Get $get) => $get('metodo_pago') === 'efectivo')
                        ->columnSpan(1),
                ])
                ->columns(4),

            Section::make('Notas')
                ->schema([
                    Textarea::make('notas')->label('')->rows(2)
                        ->maxLength(1000)->placeholder('Observaciones...')->columnSpanFull(),
                ])
                ->collapsible()->collapsed(),
        ]);
    }

    // ─── Helpers ──────────────────────────────────────────────────

    public static function calcularTotal(Get $get): float
    {
        $total = 0;
        foreach ($get('detalles') ?? [] as $d) {
            $total += floatval($d['precio_unitario'] ?? 0) * intval($d['cantidad'] ?? 1);
        }
        return $total;
    }

    public static function recalcularTotal(Get $get, Set $set): void
    {
        $set('total', number_format(self::calcularTotal($get), 2));
    }

    public static function recalcularCambio(Get $get, Set $set): void
    {
        $recibido = floatval($get('monto_recibido') ?? 0);
        $total    = self::calcularTotal($get);
        $set('cambio', number_format(max(0, $recibido - $total), 2));
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                
                TextColumn::make('label_numero')
                    ->label('Pedido')
                    ->getStateUsing(fn (Pedido $record): string => $record->label_numero)
                   // TextColumn::make('daily_number')
                   // ->label('Pedido')
                    ->sortable(query: fn (Builder $query, string $direction) =>
                        $query->orderBy('daily_number', $direction)
                             ->orderBy('fecha_pedido', $direction)
                    )
                    ->width(90)
                    ->weight(\Filament\Support\Enums\FontWeight::Bold),

                TextColumn::make('tipo_pedido')
                    ->label('Tipo')->badge()
                    ->color(fn (string $state) => $state === 'online' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state) => ucfirst($state)),

                TextColumn::make('cliente_nombre')
                    ->label('Cliente')
                    ->getStateUsing(fn (Pedido $record): string =>
                        $record->cliente?->nombre_completo ?? $record->nombre_cliente ?? '—'
                    )
                    ->searchable(query: fn (Builder $q, string $search) =>
                        $q->where('nombre_cliente', 'like', "%{$search}%")
                          ->orWhereHas('cliente', fn ($q2) =>
                              $q2->where('nombre_completo', 'like', "%{$search}%")
                          )
                    ),

                TextColumn::make('fecha_pedido')
                    ->label('Hora')
                    ->formatStateUsing(fn (Pedido $record): string =>
                        $record->fecha_pedido->isToday()
                            ? $record->fecha_pedido->format('H:i')
                            : $record->fecha_pedido->format('d/m H:i')
                    )
                    ->sortable(),

                TextColumn::make('total')->label('Total')->money('BOB')->sortable(),

                TextColumn::make('metodo_pago')
                    ->label('Método')->badge()->color('gray')
                    ->formatStateUsing(fn (?string $state) =>
                        $state ? (Pedido::metodosPago()[$state] ?? $state) : '—'
                    )
                    ->placeholder('—'),

                TextColumn::make('estado')
                    ->label('Estado')->badge()
                    ->color(fn (string $state) => match ($state) {
                        'pendiente'  => 'warning',
                        'pagado'     => 'success',
                        'completado' => 'info',
                        'cancelado'  => 'danger',
                        default      => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => Pedido::estados()[$state] ?? $state)
                    ->sortable(),
            ])
            //->filters([
                //SelectFilter::make('estado')->label('Estado')->options(Pedido::estados()),
                //SelectFilter::make('tipo_pedido')->label('Tipo')->options([
                   // 'online' => 'Online', 'presencial' => 'Presencial',
               // ]),
            //])
            ->actions([
                Action::make('pagar')
                    ->label('Registrar Pago')
                    ->icon('heroicon-o-credit-card')
                    ->color('success')
                    ->visible(fn (Pedido $record) => $record->estado === 'pendiente')
                    ->form([
                        Select::make('metodo')
                            ->label('Método de Pago')
                            ->options(Pedido::metodosPago())
                            ->required()->native(false)->live(),

                        Select::make('caja_id')
                            ->label('Caja')
                            ->options(fn () => Caja::where('estado', 'abierta')
                                ->with('empleado')->get()
                                ->mapWithKeys(fn ($c) => [
                                    $c->id => "Caja #{$c->id} — {$c->empleado->nombre_completo}"
                                ])->toArray()
                            )
                            ->nullable()
                            ->visible(fn (Get $get) => $get('metodo') === 'efectivo'),

                        TextInput::make('monto_recibido')
                            ->label('Monto Recibido')
                            ->numeric()->prefix('Bs.')->minValue(0)
                            ->visible(fn (Get $get) => $get('metodo') === 'efectivo')
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) =>
                                $set('cambio', number_format(
                                    max(0, floatval($get('monto_recibido')) - floatval($get('monto_total'))), 2
                                ))
                            ),

                        Placeholder::make('monto_total')
                            ->label('Total a Cobrar')
                            ->content(fn ($record) => 'Bs. ' . number_format($record->total, 2)),

                        Placeholder::make('cambio_display')
                            ->label('Cambio')
                            ->content(fn (Get $get, $record): string =>
                                'Bs. ' . number_format(
                                    max(0, floatval($get('monto_recibido') ?? 0) - floatval($record->total)), 2
                                )
                            )
                            ->visible(fn (Get $get) => $get('metodo') === 'efectivo'),

                        TextInput::make('transaction_id')
                            ->label('ID Transacción')->maxLength(100)->nullable()
                            ->visible(fn (Get $get) => in_array(
                                $get('metodo'), ['tarjeta', 'transferencia', 'mercadopago', 'paypal']
                            )),
                    ])
                    ->action(function (Pedido $record, array $data): void {
                        $cambio = max(0,
                            floatval($data['monto_recibido'] ?? 0) - floatval($record->total)
                        );
                        \App\Models\Pago::create([
                            'pedido_id'      => $record->id,
                            'cliente_id'     => $record->cliente_id,
                            'caja_id'        => $data['caja_id'] ?? null,
                            'monto'          => $record->total,
                            'monto_recibido' => $data['monto_recibido'] ?? null,
                            'cambio'         => $cambio ?: null,
                            'metodo'         => $data['metodo'],
                            'estado'         => 'completado',
                            'transaction_id' => $data['transaction_id'] ?? null,
                            'fecha_pago'     => now(),
                        ]);
                        $record->update([
                            'estado'      => 'pagado',
                            'metodo_pago' => $data['metodo'],
                        ]);
                    }),

                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()->requiresConfirmation(),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('fecha_pedido', 'desc')
            ->striped();
    }

    // ─── getEloquentQuery eliminado intencionalmente ───────────────
    // withoutGlobalScopes([SoftDeletingScope::class]) en Filament v3.3.50
    // rompe getModel() durante bootedInteractsWithTable() cuando hay tabs.
    // Los registros eliminados se muestran en el tab "Historial" de ListPedidos
    // via ->modifyQueryUsing que filtra directamente en el Builder existente.
    // RestoreAction y ForceDeleteAction también se eliminaron por la misma razón.

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPedidos::route('/'),
            'create' => Pages\CreatePedido::route('/create'),
            'view'   => Pages\ViewPedido::route('/{record}'),
            'edit'   => Pages\EditPedido::route('/{record}/edit'),
        ];
    }
}
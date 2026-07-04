<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CajaResource\Pages;
use App\Filament\Resources\CajaResource\RelationManagers;
use App\Models\Caja;
use App\Models\Empleado;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CajaResource extends Resource
{
    protected static ?string $model            = Caja::class;
    protected static ?string $navigationIcon   = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel  = 'Cajas';
    protected static ?string $modelLabel       = 'Caja';
    protected static ?string $pluralModelLabel = 'Cajas';
    protected static ?int    $navigationSort   = 3;
    protected static ?string $navigationGroup  = 'Cafetería';

    // ─── FORM ─────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([

            Section::make('Apertura de Caja')
                ->schema([
                    Select::make('empleado_id')
                        ->label('Empleado Responsable')
                        ->options(
                            Empleado::where('activo', true)
                                ->orderBy('nombre_completo')
                                ->pluck('nombre_completo', 'id')
                        )
                        ->searchable()
                        ->required()
                        ->preload(),

                    TextInput::make('monto_inicial')
                        ->label('Monto Inicial (fondo de caja)')
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->default(0)
                        ->prefix('Bs.')
                        ->helperText('Dinero con el que se abre la caja. Normalmente 0.'),

                    Select::make('estado')
                        ->label('Estado')
                        ->options(Caja::estados())
                        ->default(Caja::ESTADO_ABIERTA)
                        ->required()
                        ->native(false)
                        ->live(),

                    DateTimePicker::make('fecha_apertura')
                        ->label('Fecha de Apertura')
                        ->default(now())
                        ->required()
                        ->displayFormat('d/m/Y H:i')
                        ->native(false),
                ])
                ->columns(2),

            Section::make('Cierre de Caja')
                ->schema([
                    DateTimePicker::make('fecha_cierre')
                        ->label('Fecha de Cierre')
                        ->displayFormat('d/m/Y H:i')
                        ->native(false)
                        ->nullable(),

                    TextInput::make('monto_final')
                        ->label('Monto Final (conteo físico)')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('Bs.')
                        ->nullable()
                        ->helperText('Dinero contado físicamente al cerrar'),

                    TextInput::make('diferencia')
                        ->label('Diferencia')
                        ->numeric()
                        ->prefix('Bs.')
                        ->readOnly()
                        ->nullable()
                        ->helperText('Se calcula al cerrar: monto_final − saldo_esperado'),
                ])
                ->columns(3)
                ->visible(fn (Get $get) => $get('estado') === Caja::ESTADO_CERRADA)
                ->collapsible(),
        ]);
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->width(60),

                TextColumn::make('empleado.nombre_completo')
                    ->label('Responsable')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('fecha_apertura')
                    ->label('Apertura')
                    ->formatStateUsing(fn (Caja $record): string =>
                        $record->fecha_apertura->isToday()
                            ? $record->fecha_apertura->format('H:i')
                            : $record->fecha_apertura->format('d/m/Y H:i')
                    )
                    ->sortable(),

                TextColumn::make('fecha_cierre')
                    ->label('Cierre')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Aún abierta')
                    ->sortable(),

                TextColumn::make('monto_inicial')
                    ->label('Inicio')
                    ->money('BOB'),

                // Total recaudado — suma de pagos completados en esta caja
                TextColumn::make('total_recaudado')
                    ->label('Recaudado')
                    ->getStateUsing(fn (Caja $record): float => $record->total_recaudado)
                    ->money('BOB')
                    ->color('success'),

                TextColumn::make('saldo_esperado')
                    ->label('Saldo Esperado')
                    ->getStateUsing(fn (Caja $record): float => $record->saldo_esperado)
                    ->money('BOB'),

                TextColumn::make('monto_final')
                    ->label('Conteo Final')
                    ->money('BOB')
                    ->placeholder('—'),

                TextColumn::make('diferencia')
                    ->label('Diferencia')
                    ->money('BOB')
                    ->placeholder('—')
                    ->color(fn (Caja $record): string => match (true) {
                        $record->diferencia === null       => 'gray',
                        floatval($record->diferencia) < 0 => 'danger',
                        floatval($record->diferencia) > 0 => 'warning',
                        default                           => 'success',
                    }),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'abierta'   => 'success',
                        'en_cierre' => 'warning',
                        'cerrada'   => 'gray',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string =>
                        Caja::estados()[$state] ?? $state
                    )
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(Caja::estados()),

                SelectFilter::make('empleado_id')
                    ->label('Empleado')
                    ->options(
                        Empleado::where('activo', true)
                            ->orderBy('nombre_completo')
                            ->pluck('nombre_completo', 'id')
                    )
                    ->searchable(),
            ])
            ->actions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),

                    // Iniciar cierre manual (antes de las 20:00 si se necesita)
                    Action::make('iniciar_cierre')
                        ->label('Iniciar Cierre')
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('¿Iniciar cierre de caja?')
                        ->modalDescription('La caja quedará en estado "En cierre". No se podrán registrar nuevos pedidos.')
                        ->visible(fn (Caja $record): bool =>
                            $record->estado === Caja::ESTADO_ABIERTA
                        )
                        ->action(function (Caja $record): void {
                            $record->iniciarCierre();
                        }),

                    // Cerrar definitivamente con conteo físico opcional
                    Action::make('cerrar')
                        ->label('Cerrar Caja')
                        ->icon('heroicon-o-lock-closed')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Cerrar caja del día')
                        ->modalDescription(fn (Caja $record): string =>
                            "Saldo esperado: Bs. " . number_format($record->saldo_esperado, 2) .
                            " | Recaudado: Bs. " . number_format($record->total_recaudado, 2)
                        )
                        ->form([
                            TextInput::make('monto_final_contado')
                                ->label('Monto físico contado (opcional)')
                                ->numeric()
                                ->prefix('Bs.')
                                ->minValue(0)
                                ->nullable()
                                ->helperText('Si lo dejas vacío, se cierra sin registrar diferencia.'),
                        ])
                        ->visible(fn (Caja $record): bool =>
                            in_array($record->estado, [Caja::ESTADO_ABIERTA, Caja::ESTADO_EN_CIERRE])
                        )
                        ->action(function (Caja $record, array $data): void {
                            $monto = isset($data['monto_final_contado']) && $data['monto_final_contado'] !== ''
                                ? floatval($data['monto_final_contado'])
                                : null;
                            $record->cerrar($monto);
                        }),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('fecha_apertura', 'desc')
            ->striped();
    }

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\MovimientosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListCajas::route('/'),
            'create' => Pages\CreateCaja::route('/create'),
            'view'   => Pages\ViewCaja::route('/{record}'),
            'edit'   => Pages\EditCaja::route('/{record}/edit'),
        ];
    }
}
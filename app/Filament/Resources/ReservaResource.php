<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReservaResource\Pages;
use App\Models\Cabana;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Reserva;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ReservaResource extends Resource
{
    protected static ?string $model            = Reserva::class;
    protected static ?string $navigationIcon   = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel  = 'Reservas';
    protected static ?string $modelLabel       = 'Reserva';
    protected static ?string $pluralModelLabel = 'Reservas';
    protected static ?int    $navigationSort   = 2;
    protected static ?string $navigationGroup  = 'Cabañas';

    // ─── FORM ─────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([

            Section::make('Cabaña y Cliente')
                ->schema([
                    Select::make('cabana_id')
                        ->label('Cabaña')
                        ->options(
                            Cabana::disponibles()->orderBy('nombre')->pluck('nombre', 'id')
                        )
                        ->searchable()
                        ->required()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            self::recalcularTotal($get, $set);
                        }),

                    Select::make('cliente_id')
                        ->label('Cliente')
                        ->options(
                            Cliente::orderBy('nombre_completo')->pluck('nombre_completo', 'id')
                        )
                        ->searchable()
                        ->required()
                        ->preload(),

                    Select::make('empleado_id')
                        ->label('Atendido por')
                        ->options(
                            Empleado::where('activo', true)->orderBy('nombre_completo')
                                ->pluck('nombre_completo', 'id')
                        )
                        ->searchable()
                        ->preload()
                        ->nullable(),
                ])
                ->columns(3),

            Section::make('Fechas y Huéspedes')
                ->schema([
                    DatePicker::make('check_in')
                        ->label('Check-in')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->minDate(now())
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            self::recalcularTotal($get, $set);
                        }),

                    DatePicker::make('check_out')
                        ->label('Check-out')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->minDate(fn (Get $get) => $get('check_in') ?? now()->addDay())
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            self::recalcularTotal($get, $set);
                        }),

                    TextInput::make('num_huespedes')
                        ->label('Número de Huéspedes')
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->default(1)
                        ->suffix('personas'),
                ])
                ->columns(3),

            Section::make('Resumen de Cobro')
                ->schema([
                    Placeholder::make('resumen_noches')
                        ->label('Noches')
                        ->content(function (Get $get): string {
                            $checkIn  = $get('check_in');
                            $checkOut = $get('check_out');
                            if (!$checkIn || !$checkOut) return '—';
                            $noches = \Carbon\Carbon::parse($checkIn)
                                ->diffInDays(\Carbon\Carbon::parse($checkOut));
                            return $noches . ($noches === 1 ? ' noche' : ' noches');
                        }),

                    Placeholder::make('precio_cabana')
                        ->label('Precio por Noche')
                        ->content(function (Get $get): string {
                            $cabana = Cabana::find($get('cabana_id'));
                            return $cabana ? 'Bs. ' . number_format($cabana->precio_noche, 2) : '—';
                        }),

                    TextInput::make('total')
                        ->label('Total (Bs.)')
                        ->numeric()
                        ->required()
                        ->prefix('Bs.')
                        ->helperText('Se calcula automáticamente — puedes ajustarlo manualmente'),

                    Select::make('estado')
                        ->label('Estado')
                        ->options(Reserva::estados())
                        ->default(Reserva::ESTADO_PENDIENTE)
                        ->required()
                        ->native(false),
                ])
                ->columns(2),

            Section::make('Notas')
                ->schema([
                    Textarea::make('notas')
                        ->label('Observaciones / Notas especiales')
                        ->rows(3)
                        ->maxLength(1000)
                        ->placeholder('Ej: El cliente llega tarde, necesita cuna, alérgico a mascotas...')
                        ->columnSpanFull(),
                ])
                ->collapsible()
                ->collapsed(),
        ]);
    }

    // ─── Cálculo automático del total ─────────────────────────────

    private static function recalcularTotal(Get $get, Set $set): void
    {
        $checkIn   = $get('check_in');
        $checkOut  = $get('check_out');
        $cabanaId  = $get('cabana_id');

        if (!$checkIn || !$checkOut || !$cabanaId) return;

        $noches = \Carbon\Carbon::parse($checkIn)->diffInDays(\Carbon\Carbon::parse($checkOut));
        $cabana = Cabana::find($cabanaId);

        if ($noches > 0 && $cabana) {
            $set('total', round($noches * $cabana->precio_noche, 2));
        }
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

                TextColumn::make('cabana.nombre')
                    ->label('Cabaña')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('cliente.nombre_completo')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('check_in')
                    ->label('Check-in')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('check_out')
                    ->label('Check-out')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('noches')
                    ->label('Noches')
                    ->getStateUsing(fn (Reserva $record): int => $record->noches)
                    ->suffix(' n.')
                    ->alignCenter(),

                TextColumn::make('num_huespedes')
                    ->label('Huésp.')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('total')
                    ->label('Total')
                    ->money('BOB')
                    ->sortable(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pendiente'  => 'warning',
                        'confirmada' => 'success',
                        'cancelada'  => 'danger',
                        'completada' => 'info',
                        default      => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => Reserva::estados()[$state] ?? $state)
                    ->sortable(),

                TextColumn::make('empleado.nombre_completo')
                    ->label('Atendido por')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(Reserva::estados()),

                SelectFilter::make('cabana_id')
                    ->label('Cabaña')
                    ->options(Cabana::orderBy('nombre')->pluck('nombre', 'id'))
                    ->searchable(),
            ])
            ->actions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()->requiresConfirmation(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('check_in', 'desc')
            ->striped();
    }

    // ─── SOFT DELETES ─────────────────────────────────────────────

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    // ─── PAGES ────────────────────────────────────────────────────

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListReservas::route('/'),
            'create' => Pages\CreateReserva::route('/create'),
            'view'   => Pages\ViewReserva::route('/{record}'),
            'edit'   => Pages\EditReserva::route('/{record}/edit'),
        ];
    }
}
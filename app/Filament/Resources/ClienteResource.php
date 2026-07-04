<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClienteResource\Pages;
use App\Models\Cliente;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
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
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ClienteResource extends Resource
{
    protected static ?string $model            = Cliente::class;
    protected static ?string $navigationIcon   = 'heroicon-o-users';
    protected static ?string $navigationLabel  = 'Clientes';
    protected static ?string $modelLabel       = 'Cliente';
    protected static ?string $pluralModelLabel = 'Clientes';
    protected static ?int    $navigationSort   = 1;
    protected static ?string $navigationGroup  = 'Usuarios';

    // ─── FORM ─────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([

            Section::make('Datos Personales')
                ->schema([
                    TextInput::make('nombre_completo')
                        ->label('Nombre Completo')
                        ->required()
                        ->maxLength(200)
                        ->columnSpanFull(),

                    TextInput::make('email')
                        ->label('Correo Electrónico')
                        ->email()
                        ->unique(ignoreRecord: true)
                        ->maxLength(150)
                        ->columnSpan(1),

                    TextInput::make('telefono')
                        ->label('Teléfono / Celular')
                        ->tel()
                        ->maxLength(30)
                        ->placeholder('Ej: 70012345')
                        ->columnSpan(1),

                    Textarea::make('direccion')
                        ->label('Dirección')
                        ->rows(2)
                        ->maxLength(500)
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Fidelidad')
                ->schema([
                    TextInput::make('puntos_fidelidad')
                        ->label('Puntos de Fidelidad')
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->suffix('puntos')
                        ->helperText('Los puntos se acumulan con cada reserva y pedido'),
                ])
                ->columns(1),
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

                TextColumn::make('nombre_completo')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('—')
                    ->copyable()
                    ->copyMessage('Email copiado'),

                TextColumn::make('telefono')
                    ->label('Teléfono')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('reservas_count')
                    ->label('Reservas')
                    ->counts('reservas')
                    ->badge()
                    ->color('info'),

                TextColumn::make('puntos_fidelidad')
                    ->label('Puntos')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 100 => 'success',
                        $state >= 50  => 'warning',
                        $state > 0    => 'info',
                        default       => 'gray',
                    })
                    ->suffix(' pts'),

                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),

                Filter::make('con_puntos')
                    ->label('Con puntos de fidelidad')
                    ->query(fn (Builder $q) => $q->where('puntos_fidelidad', '>', 0)),

                Filter::make('con_email')
                    ->label('Con email registrado')
                    ->query(fn (Builder $q) => $q->whereNotNull('email')),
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
            ->defaultSort('nombre_completo')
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
            'index'  => Pages\ListClientes::route('/'),
            'create' => Pages\CreateCliente::route('/create'),
            'view'   => Pages\ViewCliente::route('/{record}'),
            'edit'   => Pages\EditCliente::route('/{record}/edit'),
        ];
    }
}
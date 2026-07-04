<?php

namespace App\Filament\Pages;

use App\Models\Caja;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class Dashboard extends \Filament\Pages\Dashboard
{
    // Propiedad pública para controlar qué modal mostrar
    public bool $mostrarModalCaja = false;
    public string $tipoModalCaja  = '';

    public function mount(): void
    {
        parent::mount();

        // Solo verificamos el estado — NO llamamos mountAction() aquí
        // El modal se dispara via JS después de que Livewire termina de montar
        $cajaDehoy = Caja::cajaDeHoy();

        if ($cajaDehoy === null) {
            $this->tipoModalCaja = 'apertura';
        } else {
            $this->tipoModalCaja = 'info';
        }

        $this->mostrarModalCaja = true;
    }

    // Livewire llama esto cuando la página terminó de renderizar en el browser
    public function booted(): void
    {
        if ($this->mostrarModalCaja) {
            if ($this->tipoModalCaja === 'apertura') {
                $this->dispatch('open-modal', id: 'modal-caja-apertura');
            } else {
                $this->dispatch('open-modal', id: 'modal-caja-info');
            }
        }
    }

    protected function getAbrirCajaAction(): Action
    {
        return Action::make('abrirCaja')
            ->label('Abrir caja del día')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->closeModalByClickingAway(false)
            ->modalWidth('md')
            ->form([
                Placeholder::make('info')
                    ->label('')
                    ->content('Buenos días. No hay caja abierta hoy. Ingresa el monto inicial para comenzar.'),

                TextInput::make('monto_inicial')
                    ->label('Monto inicial de caja')
                    ->numeric()
                    ->prefix('Bs.')
                    ->default(0)
                    ->minValue(0)
                    ->required()
                    ->helperText('Normalmente 0. Cambia si tienes fondo de apertura.'),
            ])
            ->action(function (array $data): void {
                $usuario = Auth::user();

                Caja::create([
                    'empleado_id'    => $usuario->empleado?->id,
                    'usuario_id'     => $usuario->id,
                    'monto_inicial'  => floatval($data['monto_inicial']),
                    'estado'         => Caja::ESTADO_ABIERTA,
                    'fecha_apertura' => now(),
                ]);

                $this->mostrarModalCaja = false;

                Notification::make()
                    ->title('Caja abierta')
                    ->body('¡Buen turno!')
                    ->success()
                    ->send();
            });
    }

    protected function getInfoCajaAction(): Action
    {
        return Action::make('infoCaja')
            ->label('Continuar turno')
            ->icon('heroicon-o-arrow-right-circle')
            ->color('info')
            ->closeModalByClickingAway(false)
            ->modalWidth('md')
            ->form(function (): array {
                $caja = Caja::cajaDeHoy();
                if (!$caja) return [];

                return [
                    Placeholder::make('apertura')
                        ->label('Caja abierta a las')
                        ->content(
                            $caja->fecha_apertura->format('H:i') .
                            ' por ' . ($caja->empleado?->nombre_completo ?? 'N/D')
                        ),

                    Placeholder::make('recaudado')
                        ->label('Monto recaudado hasta ahora')
                        ->content('Bs. ' . number_format($caja->total_recaudado, 2)),

                    Placeholder::make('saldo')
                        ->label('Saldo esperado en caja')
                        ->content('Bs. ' . number_format($caja->saldo_esperado, 2)),
                ];
            })
            ->action(function (): void {
                $this->mostrarModalCaja = false;

                Notification::make()
                    ->title('Turno activo')
                    ->body('Continuando con la caja del día.')
                    ->info()
                    ->send();
            });
    }

    protected function getHeaderActions(): array
    {
        $cajaDehoy = Caja::cajaDeHoy();

        return $cajaDehoy === null
            ? [$this->getAbrirCajaAction()]
            : [$this->getInfoCajaAction()];
    }
}
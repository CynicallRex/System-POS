<?php

namespace App\Console\Commands;

use App\Models\Caja;
use Illuminate\Console\Command;

class CerrarCajasCommand extends Command
{
    /**
     * Se ejecuta a las 20:00 → pone cajas en 'en_cierre'
     * Se ejecuta a las 20:01 → cierra definitivamente
     */
    protected $signature   = 'cajas:cierre-automatico {--fase=1}';
    protected $description = 'Cierre automático de cajas al final del día';

    public function handle(): void
    {
        $fase = (int) $this->option('fase');

        if ($fase === 1) {
            // 20:00 — iniciar cierre (bloquea nuevos pedidos)
            $abiertas = Caja::where('estado', Caja::ESTADO_ABIERTA)
                ->whereDate('fecha_apertura', now()->toDateString())
                ->get();

            foreach ($abiertas as $caja) {
                $caja->iniciarCierre();
                $this->info("Caja #{$caja->id} puesta en cierre.");
            }

            $this->info("Fase 1 completada: {$abiertas->count()} caja(s) en cierre.");

        } elseif ($fase === 2) {
            // 20:01 — cierre definitivo
            $enCierre = Caja::where('estado', Caja::ESTADO_EN_CIERRE)
                ->whereDate('fecha_apertura', now()->toDateString())
                ->get();

            foreach ($enCierre as $caja) {
                $caja->cerrar(); // sin monto físico — lo registra el jefe después
                $this->info("Caja #{$caja->id} cerrada definitivamente.");
            }

            $this->info("Fase 2 completada: {$enCierre->count()} caja(s) cerradas.");
        }
    }
}
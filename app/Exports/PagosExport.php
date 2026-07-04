<?php

namespace App\Exports;

use App\Models\Pago;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PagosExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithTitle
{
    public function __construct(
        private string $desde,
        private string $hasta,
    ) {}

    public function collection()
    {
        return Pago::with(['cliente', 'pedido', 'reserva'])
            ->whereDate('fecha_pago', '>=', $this->desde)
            ->whereDate('fecha_pago', '<=', $this->hasta)
            ->where('estado', 'completado')
            ->orderBy('fecha_pago')
            ->get();
    }

    public function headings(): array
    {
        return [
            '#',
            'Fecha',
            'Origen',
            'Cliente',
            'Método',
            'Monto',
            'Recibido (efectivo)',
            'Cambio entregado',
            'Ganancia neta',
            'Estado',
        ];
    }

    public function map($pago): array
    {
        $origen = $pago->pedido_id
            ? "Pedido #{$pago->pedido_id}"
            : ($pago->reserva_id ? "Reserva #{$pago->reserva_id}" : '—');

        $cliente = $pago->cliente?->nombre_completo
            ?? $pago->pedido?->nombre_cliente
            ?? '—';

        $gananciaNeta = $pago->metodo === 'efectivo'
            ? floatval($pago->monto_recibido) - floatval($pago->cambio)
            : floatval($pago->monto);

        return [
            $pago->id,
            Carbon::parse($pago->fecha_pago)->format('d/m/Y H:i'),
            $origen,
            $cliente,
            Pago::metodos()[$pago->metodo] ?? $pago->metodo,
            number_format($pago->monto, 2),
            $pago->metodo === 'efectivo' ? number_format($pago->monto_recibido, 2) : '—',
            $pago->cambio > 0 ? number_format($pago->cambio, 2) : '—',
            number_format($gananciaNeta, 2),
            Pago::estados()[$pago->estado] ?? $pago->estado,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => '16a34a']],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }

    public function title(): string
    {
        return "Pagos {$this->desde} al {$this->hasta}";
    }
}
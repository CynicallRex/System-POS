<?php

namespace App\Filament\Resources\CabanaResource\Pages;

use App\Filament\Resources\CabanaResource;
use App\Models\CabanaImagen;
use Filament\Resources\Pages\CreateRecord;

class CreateCabana extends CreateRecord
{
    protected static string $resource = CabanaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    // Después de crear la cabaña, guardar las imágenes del Repeater
    protected function afterCreate(): void
    {
        $this->guardarImagenes($this->record->id);
    }

    private function guardarImagenes(int $cabanaId): void
    {
        $imagenesData = $this->data['imagenes_data'] ?? [];

        if (empty($imagenesData)) {
            return;
        }

        // Si alguna está marcada como portada, desmarcar todas primero
        $tienePortada = collect($imagenesData)->contains('es_portada', true);
        if ($tienePortada) {
            CabanaImagen::where('cabana_id', $cabanaId)->update(['es_portada' => false]);
        }

        foreach ($imagenesData as $imagen) {
            if (empty($imagen['url_imagen'])) {
                continue;
            }

            CabanaImagen::create([
                'cabana_id'  => $cabanaId,
                'url_imagen' => $imagen['url_imagen'],
                'titulo'     => $imagen['titulo'] ?? null,
                'orden'      => $imagen['orden'] ?? 0,
                'es_portada' => $imagen['es_portada'] ?? false,
            ]);
        }
    }
}
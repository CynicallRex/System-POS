<?php

namespace App\Filament\Resources\CabanaResource\Pages;

use App\Filament\Resources\CabanaResource;
use App\Models\CabanaImagen;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCabana extends EditRecord
{
    protected static string $resource = CabanaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    // Al cargar el form de edición, rellenar el Repeater con las imágenes existentes
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['imagenes_data'] = CabanaImagen::where('cabana_id', $this->record->id)
            ->orderBy('orden')
            ->get()
            ->map(fn ($img) => [
                'url_imagen' => $img->url_imagen,
                'titulo'     => $img->titulo,
                'orden'      => $img->orden,
                'es_portada' => (bool) $img->es_portada,
            ])
            ->toArray();

        return $data;
    }

    // Al guardar, sincronizar: borrar las viejas e insertar las nuevas
    protected function afterSave(): void
    {
        $cabanaId     = $this->record->id;
        $imagenesData = $this->data['imagenes_data'] ?? [];

        // Borrar todas las imágenes anteriores
        CabanaImagen::where('cabana_id', $cabanaId)->delete();

        if (empty($imagenesData)) {
            return;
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
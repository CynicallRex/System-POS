<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CabanaImagen extends Model
{
    protected $table = 'cabanas_imagenes';

    const UPDATED_AT = null;

    protected $fillable = [
        'cabana_id',
        'url_imagen',
        'titulo',
        'orden',
        'es_portada',
    ];

    protected function casts(): array
    {
        return [
            'es_portada'  => 'boolean',
            'orden'       => 'integer',
            'created_at'  => 'datetime',
        ];
    }

    public function cabana(): BelongsTo
    {
        return $this->belongsTo(Cabana::class, 'cabana_id');
    }
}
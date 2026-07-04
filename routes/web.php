<?php

use Illuminate\Support\Facades\Route;

// Redirige la raíz directamente al panel de Filament
Route::get('/', function () {
    return redirect('/admin');
});

// Las rutas de Breeze (auth.php) fueron eliminadas porque
// el proyecto usa exclusivamente Filament para autenticación.
// Tener ambos activos causaba conflicto en el logout:
// POST /logout (Breeze) vs POST /admin/logout (Filament).
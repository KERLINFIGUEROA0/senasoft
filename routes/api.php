<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ParqueaderoController;

Route::post('/parqueadero/entrada', [ParqueaderoController::class, 'registrarEntrada']);
Route::post('/parqueadero/salida', [ParqueaderoController::class, 'registrarSalida']);
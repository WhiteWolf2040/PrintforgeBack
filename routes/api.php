<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CotizacionController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\GastoController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\EventoController;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/login/google', [AuthController::class, 'loginConGoogle']);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/mi-cuenta/notificaciones', [AuthController::class, 'actualizarNotificaciones']);

    Route::get('/cotizaciones/pendientes', [CotizacionController::class, 'pendientes']);
    Route::get('/cotizaciones', [CotizacionController::class, 'index']);
    Route::post('/cotizaciones', [CotizacionController::class, 'store']);


        Route::get('/clientes', [ClienteController::class, 'index']);
    Route::post('/clientes', [ClienteController::class, 'store']);
    Route::put('/clientes/{id}', [ClienteController::class, 'update']);
    Route::delete('/clientes/{id}', [ClienteController::class, 'destroy']);

    Route::get('/pedidos', [PedidoController::class, 'index']);
Route::post('/pedidos', [PedidoController::class, 'store']);
Route::patch('/pedidos/{id}', [PedidoController::class, 'updateEstado']);
Route::post('/pedidos/{id}/anticipo', [PedidoController::class, 'registrarAnticipo']);
Route::delete('/pedidos/{id}', [PedidoController::class, 'destroy']);
Route::get('/pedidos/buscar', [PedidoController::class, 'buscarPorFolio']);

Route::get('/pagos', [PagoController::class, 'index']);
Route::get('/pagos/resumen', [PagoController::class, 'resumen']);
Route::put('/pagos/resumen', [PagoController::class, 'actualizarSaldoInicial']);
Route::delete('/pagos/{id}', [PagoController::class, 'destroy']);

    Route::get('/gastos', [GastoController::class, 'index']);
    Route::post('/gastos', [GastoController::class, 'store']);
    Route::put('/gastos/{id}', [GastoController::class, 'update']);
    Route::delete('/gastos/{id}', [GastoController::class, 'destroy']);

// Materiales
    Route::get('/materiales', [MaterialController::class, 'index']);
    Route::post('/materiales', [MaterialController::class, 'store']);
    Route::delete('/materiales/categoria/{tipo}', [MaterialController::class, 'destroyCategoria']);
    Route::delete('/materiales/{id}', [MaterialController::class, 'destroy']);
    Route::patch('/materiales/{id}/stock', [MaterialController::class, 'ajustarStock']);
    Route::post('/materiales/{id}/compra', [MaterialController::class, 'registrarCompra']);

    Route::get('/eventos', [EventoController::class, 'index']);
    Route::get('/eventos/{id}', [EventoController::class, 'show']);
    Route::middleware(EnsureAdminRole::class)->group(function () {
        Route::post('/eventos', [EventoController::class, 'store']);
        Route::patch('/eventos/{id}', [EventoController::class, 'update']);
        Route::delete('/eventos/{id}', [EventoController::class, 'destroy']);
        Route::post('/eventos/{eventoId}/inventario', [EventoController::class, 'storeInventario']);
        Route::patch('/eventos/{eventoId}/inventario/{itemId}', [EventoController::class, 'updateInventario']);
        Route::delete('/eventos/{eventoId}/inventario/{itemId}', [EventoController::class, 'destroyInventario']);
    });
});
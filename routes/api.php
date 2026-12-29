<?php

use App\Http\Controllers\Api\ClientController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/clients', [ClientController::class, 'index'])
    ->name('clients.index');

Route::patch('/clients/{client}', [ClientController::class, 'update'])
    ->name('clients.update');

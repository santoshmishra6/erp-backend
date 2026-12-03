<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LoginController;


Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout']);

// Protected APIs
Route::middleware('api.auth')->group(function () {

    Route::get('/customers', [CustomerController::class, 'index']);

    // Add other protected APIs here

});

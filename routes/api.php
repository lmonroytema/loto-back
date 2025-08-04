<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\LockoutController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\Fs82RecordController;
use App\Http\Controllers\Api\FormController;
use App\Http\Controllers\Api\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Rutas públicas de autenticación
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas por autenticación
Route::middleware('auth:sanctum')->group(function () {
    
    // Autenticación
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/alerts', [DashboardController::class, 'alerts']);
    Route::get('/dashboard/charts', [DashboardController::class, 'charts']);
    Route::get('/dashboard/health', [DashboardController::class, 'health']);
    
    // Equipos
    Route::apiResource('equipment', EquipmentController::class);
    Route::get('/equipment-available', [EquipmentController::class, 'available']);
    Route::get('/equipment-stats', [EquipmentController::class, 'stats']);
    
    // Bloqueos (Lockouts)
    Route::apiResource('lockouts', LockoutController::class);
    Route::get('/lockouts-active', [LockoutController::class, 'active']);
    Route::get('/lockouts-expiring', [LockoutController::class, 'expiringSoon']);
    Route::get('/lockouts-stats', [LockoutController::class, 'stats']);
    Route::post('/lockouts/{lockout}/extend', [LockoutController::class, 'extend']);
    Route::post('/lockouts/{lockout}/release', [LockoutController::class, 'release']);
    Route::post('/lockouts/{lockout}/workers', [LockoutController::class, 'addWorker']);
    Route::delete('/lockouts/{lockout}/workers/{user}', [LockoutController::class, 'removeWorker']);
    
    // Usuarios
    Route::apiResource('users', UserController::class);
    Route::get('/users-roles', [UserController::class, 'roles']);
    Route::get('/users-supervisors', [UserController::class, 'supervisors']);
    Route::get('/users-stats', [UserController::class, 'stats']);
    Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus']);
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword']);
    
    // Registros FS-82
    Route::apiResource('fs82-records', Fs82RecordController::class);
    Route::post('/fs82-records/{fs82Record}/contact-worker', [Fs82RecordController::class, 'markWorkerContacted']);
    Route::post('/fs82-records/{fs82Record}/add-witness', [Fs82RecordController::class, 'addWitness']);
    
    // Formularios FS-03 y FS-81
    Route::get('/fs03-records', [FormController::class, 'getFS03Records']);
    Route::post('/fs03-records', [FormController::class, 'createFS03']);
    Route::get('/fs03-records/{id}/pdf', [FormController::class, 'generateFS03']);
    
    Route::get('/fs81-records', [FormController::class, 'getFS81Records']);
    Route::post('/fs81-records', [FormController::class, 'createFS81']);
    Route::get('/fs81-records/{id}/pdf', [FormController::class, 'exportFS81']);
});

// Ruta de verificación de salud de la API
Route::get('/health', [DashboardController::class, 'health']);
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login/send-otp', [AuthController::class, 'sendOtp'])->name('login.send-otp');
    Route::post('/login/verify-otp', [AuthController::class, 'verifyOtp'])->name('login.verify-otp');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/sidebar', [ChatController::class, 'getSidebarData']);
    Route::post('/chat/request', [ChatController::class, 'sendRequest']);
    Route::post('/chat/request/{id}', [ChatController::class, 'handleRequest']);
    Route::get('/chat/messages/{userId}', [ChatController::class, 'getMessages']);
    Route::post('/chat/messages/{userId}', [ChatController::class, 'sendMessage']);
});

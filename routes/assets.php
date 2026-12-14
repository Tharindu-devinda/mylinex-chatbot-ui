<?php

use Illuminate\Support\Facades\Route;
use Mylinex\ChatbotUi\Http\Controllers\AssetController;
use Mylinex\ChatbotUi\Http\Controllers\AuthenticatedUserController;

Route::get('/chatbot-ui/assets/{asset}', AssetController::class)
    ->where('asset', '.*')
    ->name('chatbot-ui.assets');

Route::middleware(['web', 'auth'])
    ->get('/chatbot-ui/user', AuthenticatedUserController::class)
    ->name('chatbot-ui.user');

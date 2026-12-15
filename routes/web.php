<?php

use Illuminate\Support\Facades\Route;
use Mylinex\ChatbotUi\Http\Controllers\AuthenticatedUserController;

Route::middleware(['web', 'auth'])
    ->get('/chatbot-ui/user', AuthenticatedUserController::class)
    ->name('chatbot-ui.user');

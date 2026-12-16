<?php

use Illuminate\Support\Facades\Route;
use Mylinex\ChatbotUi\Http\Controllers\ChatController;

Route::middleware(['web', 'auth'])
    ->post('/chatbot-ui/chat', ChatController::class)
    ->name('chatbot-ui.chat');

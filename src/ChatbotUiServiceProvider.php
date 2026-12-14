<?php

namespace Mylinex\ChatbotUi;

use Illuminate\Routing\Events\ResponsePrepared;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Mylinex\ChatbotUi\Listeners\InjectChatbotWidget;

class ChatbotUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/chatbot-ui.php', 'chatbot-ui');
    }

    public function boot(): void
    {
        Event::listen(ResponsePrepared::class, [InjectChatbotWidget::class, 'handle']);

        $viewsPath = __DIR__ . '/../resources/views';

        $this->loadViewsFrom($viewsPath, 'chatbot-ui');
        $this->loadRoutesFrom(__DIR__ . '/../routes/assets.php');
    }
}

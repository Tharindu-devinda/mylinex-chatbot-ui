<?php

namespace Mylinex\ChatbotUi;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ChatbotUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/chatbot-ui.php', 'chatbot-ui');
    }

    public function boot(): void
    {
        $viewsPath = __DIR__ . '/../resources/views';
        $cssPath = __DIR__ . '/../resources/css/style.css';
        $jsPath = __DIR__ . '/../resources/js/chat.js';
        $configPath = __DIR__ . '/../config/chatbot-ui.php';

        $this->loadViewsFrom($viewsPath, 'chatbot-ui');

        View::composer('chatbot-ui::*', static function ($view) use ($cssPath, $jsPath): void {
            $publishedCss = function_exists('public_path') ? public_path('vendor/chatbot-ui/css/style.css') : '';
            $publishedJs = function_exists('public_path') ? public_path('vendor/chatbot-ui/js/chat.js') : '';

            $view->with([
                'chatbotInlineCss' => (! $publishedCss || ! is_file($publishedCss)) && is_file($cssPath)
                    ? file_get_contents($cssPath)
                    : '',
                'chatbotInlineJs' => (! $publishedJs || ! is_file($publishedJs)) && is_file($jsPath)
                    ? file_get_contents($jsPath)
                    : '',
            ]);
        });

        if ($this->app->runningInConsole()) {
            // php artisan vendor:publish --tag=chatbot-ui-config
            $this->publishes([
                $configPath => config_path('chatbot-ui.php'),
            ], 'chatbot-ui-config');

            // php artisan vendor:publish --tag=chatbot-ui-views
            // $this->publishes([
            //     $viewsPath => resource_path('views/vendor/chatbot-ui'),
            // ], 'chatbot-ui-views');

            // // php artisan vendor:publish --tag=chatbot-ui-assets
            // $this->publishes([
            //     __DIR__ . '/../resources/css' => public_path('vendor/chatbot-ui/css'),
            //     __DIR__ . '/../resources/js' => public_path('vendor/chatbot-ui/js'),
            // ], 'chatbot-ui-assets');
        }
    }
}

<?php

namespace Mylinex\ChatbotUi;

use Illuminate\Routing\Events\ResponsePrepared;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Mylinex\ChatbotUi\Listeners\InjectChatbotWidget;
use Mylinex\ChatbotUi\Services\AiCoreClient;

class ChatbotUiServiceProvider extends ServiceProvider
{
    private const SVG_ICONS = [
        'bot' => 'resources/images/bot-icon.svg',
        'message' => 'resources/images/message-icon.svg',
        'close' => 'resources/images/circle-xmark-icon.svg',
        'send' => 'resources/images/send-icon.svg',
        'stop' => 'resources/images/stop-solid-full.svg',
        'user' => 'resources/images/user-regular-full.svg',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/chatbot-ui.php', 'chatbot-ui');

        $this->app->singleton(AiCoreClient::class, function ($app): AiCoreClient {
            $config = $app['config']->get('chatbot-ui', []);
            $port = $config['gateway_port'] ?? $config['ai_core_port'] ?? null;

            return new AiCoreClient(
                baseUrl: $config['api_base_url'] ?? null,
                port: $port !== null ? (string) $port : null,
                apiKey: $config['api_key'] ?? null,
                privateKeyPath: $config['private_key_path'] ?? null,
                basePath: method_exists($app, 'basePath') ? $app->basePath() : null,
                timeout: (int) ($config['timeout'] ?? 30),
            );
        });
    }

    public function boot(): void
    {
        Event::listen(ResponsePrepared::class, [InjectChatbotWidget::class, 'handle']);

        $viewsPath = __DIR__ . '/../resources/views';

        $this->loadViewsFrom($viewsPath, 'chatbot-ui');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');

        View::composer('chatbot-ui::*', function ($view): void {
            $view->with([
                'chatbotInlineCss' => $this->buildInlineCss(),
                'chatbotInlineMarkedJs' => $this->readInlineAsset('resources/js/marked.umd.js', 'script'),
                'chatbotInlineJs' => $this->readInlineAsset('resources/js/chat.js', 'script'),
            ]);
        });
    }

    private function buildInlineCss(): string
    {
        static $cachedCss = null;

        if ($cachedCss !== null) {
            return $cachedCss;
        }

        $iconDeclarations = [];

        foreach (self::SVG_ICONS as $name => $relativePath) {
            $svg = $this->readInlineAsset($relativePath, 'raw');
            if ($svg === '') {
                continue;
            }

            $iconDeclarations[] = sprintf(
                '--chatbot-icon-%s: url("data:image/svg+xml;base64,%s");',
                $name,
                base64_encode($svg)
            );
        }

        $iconsCss = $iconDeclarations !== []
            ? ".chatbot-widget {\n    " . implode("\n    ", $iconDeclarations) . "\n}\n\n"
            : '';

        return $cachedCss = $iconsCss . $this->readInlineAsset('resources/css/style.css', 'style');
    }

    private function readInlineAsset(string $relativePath, string $tag): string
    {
        static $cache = [];

        if (isset($cache[$relativePath])) {
            return $cache[$relativePath];
        }

        $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        if (! is_file($fullPath)) {
            return $cache[$relativePath] = '';
        }

        $contents = file_get_contents($fullPath);
        if ($contents === false) {
            return $cache[$relativePath] = '';
        }

        if ($tag === 'script') {
            $contents = str_ireplace('</script', '<\/script', $contents);
        } elseif ($tag === 'style') {
            $contents = str_ireplace('</style', '<\/style', $contents);
        }

        return $cache[$relativePath] = $contents;
    }
}

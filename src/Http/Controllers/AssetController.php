<?php

namespace Mylinex\ChatbotUi\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssetController
{
    private const ASSETS = [
        'font-awesome/font-awesome.min.css' => ['resources/css/font-awesome.min.css', 'text/css; charset=UTF-8'],
        'fonts/fontawesome-webfont.eot' => ['resources/fonts/fontawesome-webfont.eot', 'application/vnd.ms-fontobject'],
        'fonts/fontawesome-webfont.svg' => ['resources/fonts/fontawesome-webfont.svg', 'image/svg+xml'],
        'fonts/fontawesome-webfont.ttf' => ['resources/fonts/fontawesome-webfont.ttf', 'font/ttf'],
        'fonts/fontawesome-webfont.woff' => ['resources/fonts/fontawesome-webfont.woff', 'font/woff'],
        'fonts/fontawesome-webfont.woff2' => ['resources/fonts/fontawesome-webfont.woff2', 'font/woff2'],
        'marked.js' => ['resources/js/marked.umd.js', 'text/javascript; charset=UTF-8'],
        'chatbot.css' => ['resources/css/style.css', 'text/css; charset=UTF-8'],
        'chatbot.js' => ['resources/js/chat.js', 'text/javascript; charset=UTF-8'],
    ];

    public function __invoke(string $asset): BinaryFileResponse
    {
        abort_unless(isset(self::ASSETS[$asset]), 404);

        [$relativePath, $contentType] = self::ASSETS[$asset];
        $filePath = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        abort_unless(is_file($filePath), 404);

        return response()->file($filePath, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}

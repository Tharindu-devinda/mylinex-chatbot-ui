<?php

namespace Mylinex\ChatbotUi\Listeners;

use Illuminate\Routing\Events\ResponsePrepared;
use Illuminate\Support\Facades\Blade;
use Symfony\Component\HttpFoundation\Response;

class InjectChatbotWidget
{
    public function handle(ResponsePrepared $event): void
    {
        $response = $event->response;

        if (
            ! $event->request?->user()
            || $event->request?->isXmlHttpRequest()
            || $event->request?->headers->has('HX-Request')
            || ! $response->isSuccessful()
            || ! str_starts_with(strtolower((string) $response->headers->get('Content-Type')), 'text/html')
        ) {
            return;
        }

        $content = $response->getContent();

        if (! is_string($content) || str_contains($content, 'id="chatbotRoot"')) {
            return;
        }

        $widget = Blade::render('<x-chatbot-ui::chatbot />');
        $bodyClosingTag = stripos($content, '</body>');

        if ($bodyClosingTag === false) {
            $content .= $widget;
        } else {
            $content = substr_replace($content, $widget . "\n", $bodyClosingTag, 0);
        }

        $response->setContent($content);
        $response->headers->remove('Content-Length');
    }
}

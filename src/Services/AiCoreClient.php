<?php

namespace Mylinex\ChatbotUi\Services;

use DomainException;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiCoreClient
{
    public function __construct(
        private readonly ?string $baseUrl = null,
        private readonly ?string $port = null,
        private readonly ?string $apiKey = null,
        private readonly ?string $privateKeyPath = null,
        private readonly int $timeout = 30,
    ) {
    }

    /**
     * Sign and forward a chat message with verified user details to the Gateway.
     *
     * @param  array{id: mixed, name: mixed}  $authUser
     */
    public function sendMessage(string $message, array $authUser): Response
    {
        $url = $this->resolveBaseUrl() . '/api/v1/chat';
        $issuedAt = time();
        $payload = [
            'iss' => config('app.url'),
            'sub' => (string) $authUser['id'],
            'iat' => $issuedAt,
            'exp' => $issuedAt + 300,
            'name' => $authUser['name'],
        ];

        try {
            $keyPath = base_path($this->privateKeyPath);
            if (! is_file($keyPath)) {
                throw new RuntimeException('Chatbot signing key file was not found. Check CHATBOT_UI_PRIVATE_KEY_PATH.');
            }

            $privateKey = file_get_contents($keyPath);
            $jwt = JWT::encode($payload, $privateKey, 'RS256');
        } catch (DomainException $exception) {
            throw new RuntimeException('Failed to sign the Chatbot Gateway request.', 0, $exception);
        }

        $pending = Http::timeout($this->timeout)
            ->acceptJson()
            ->withToken($jwt);

        $apiKey = trim((string) ($this->apiKey ?? ''));
        if ($apiKey !== '') {
            $pending = $pending->withHeaders([
                'X-API-Key' => $apiKey,
            ]);
        }

        return $pending->post($url, [
            'message' => $message,
            'authuser' => $authUser,
        ]);
    }

    public function resolveBaseUrl(): string
    {
        $rawUrl = trim((string) ($this->baseUrl ?? ''));
        $port = trim((string) ($this->port ?? ''));

        if ($rawUrl === '' && $port !== '') {
            $rawUrl = 'http://127.0.0.1';
        }

        if ($rawUrl === '') {
            throw new RuntimeException('Chatbot Gateway base URL is not configured (CHATBOT_UI_API_BASE_URL).');
        }

        $parts = parse_url($rawUrl);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('Chatbot Gateway base URL is invalid.');
        }

        $effectivePort = $port !== '' ? ':' . $port : (isset($parts['port']) ? ':' . $parts['port'] : '');
        $path = isset($parts['path']) ? rtrim($parts['path'], '/') : '';

        return sprintf('%s://%s%s%s', $parts['scheme'], $parts['host'], $effectivePort, $path);
    }
}

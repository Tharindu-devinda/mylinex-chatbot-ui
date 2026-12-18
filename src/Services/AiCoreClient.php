<?php

namespace Mylinex\ChatbotUi\Services;

use DomainException;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiCoreClient
{
    public function __construct(
        private readonly ?string $baseUrl = null,
        private readonly ?string $privateKeyPath = null,
        private readonly int $timeout = 30,
        private readonly int $jwtTtlSeconds = 300,
    ) {
    }

    /**
     * Sign and forward a chat message with verified user details to the Gateway.
     *
     * @param  array{
     *     id: mixed
     * }  $authUser
     */
    public function sendMessage(string $message, array $authUser): Response
    {
        $baseUrl = rtrim((string) ($this->baseUrl ?? ''), '/');
        if ($baseUrl === '') {
            throw new RuntimeException('Chatbot Gateway base URL is not configured (CHATBOT_UI_API_BASE_URL).');
        }

        $url = $baseUrl . '/api/v1/chat';
        $issuedAt = time();
        $payload = [
            'iss' => config('app.url'),
            'sub' => (string) $authUser['id'],
            'iat' => $issuedAt,
            'exp' => $issuedAt + $this->jwtTtlSeconds,
        ];

        try {
            $keyPath = base_path($this->privateKeyPath);
            if (! is_file($keyPath)) {
                throw new RuntimeException('Chatbot signing key file was not found. Check CHATBOT_UI_PRIVATE_KEY_PATH.');
            }

            $privateKey = file_get_contents($keyPath);

            $jwt = Cache::remember('access_token', $this->jwtTtlSeconds, function () use ($payload, $privateKey) {
                return JWT::encode($payload, $privateKey, 'RS256');
            });

            return Http::timeout($this->timeout)->acceptJson()->withCookies([
                'access_token' => $jwt
            ], 'localhost')->post($url, [
                'message' => $message,
                'authuser' => $authUser,
            ]);
        } catch (DomainException $exception) {
            throw new RuntimeException('Failed to sign the Chatbot Gateway request.', 0, $exception);
        }

        $pending = Http::timeout($this->timeout)
            ->acceptJson();

        return $pending->post($url, [
            'message' => $message,
            'authuser' => $authUser,
        ]);
    }
}

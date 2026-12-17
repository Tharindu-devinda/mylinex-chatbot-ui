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
        private readonly ?string $apiKey = null,
        private readonly ?string $privateKeyPath = null,
        private readonly int $timeout = 30,
    ) {
    }

    /**
     * Sign and forward a chat message with verified user details to the Gateway.
     *
     * @param  array{
     *     id: mixed,
     *     billing_account_id: mixed,
     *     corporation_id: mixed,
     *     department_id: mixed,
     *     email: mixed,
     *     name: mixed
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
            'user_id' => $authUser['id'],
            'billing_account_id' => $authUser['billing_account_id'],
            'corporation_id' => $authUser['corporation_id'],
            'department_id' => $authUser['department_id'],
            'email' => $authUser['email'],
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
}

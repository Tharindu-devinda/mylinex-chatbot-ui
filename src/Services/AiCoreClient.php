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
        private readonly ?string $basePath = null,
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
            $jwt = JWT::encode($payload, $this->loadPrivateKey(), 'RS256');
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

    private function loadPrivateKey(): string
    {
        $path = trim((string) ($this->privateKeyPath ?? ''));
        if ($path === '') {
            throw new RuntimeException('Chatbot signing key path is not configured (CHATBOT_UI_PRIVATE_KEY_PATH).');
        }

        $resolvedPath = $this->resolveFilePath($path);
        if (! is_file($resolvedPath) || ! is_readable($resolvedPath)) {
            throw new RuntimeException(sprintf('Chatbot signing key file is missing or unreadable at [%s].', $resolvedPath));
        }

        $privateKey = file_get_contents($resolvedPath);
        if ($privateKey === false || trim($privateKey) === '') {
            throw new RuntimeException(sprintf('Chatbot signing key file [%s] is empty or unreadable.', $resolvedPath));
        }

        return $privateKey;
    }

    public function resolveFilePath(string $path): string
    {
        if ($this->isAbsolutePath($path) || $this->basePath === null || trim($this->basePath) === '') {
            return $path;
        }

        $normalizedBase = rtrim($this->basePath, "\\/");
        $normalizedRelative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), "\\/");

        return $normalizedBase . DIRECTORY_SEPARATOR . $normalizedRelative;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }
}

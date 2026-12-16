<?php

namespace Mylinex\ChatbotUi\Services;

use Firebase\JWT\JWT;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiCoreClient
{
    public function __construct(
        private readonly ?string $baseUrl = null,
        private readonly ?string $port = null,
        private readonly ?string $apiKey = null,
        private readonly ?string $publicKeyPath = null,
        private readonly ?string $basePath = null,
        private readonly int $timeout = 30,
    ) {
    }

    /**
     * Forward a chat message and verified user details to the Chatbot Gateway.
     *
     * @param  array{id: mixed, name: mixed}  $authUser
     */
    public function sendMessage(string $message, array $authUser): Response
    {
        $privateKey = File::get(storage_path('oauth-private.key'));

        $issuedAt = time();
        $expirationTime = $issuedAt + (60 * 60); // Valid for 1 hour

        $payload = [
            'iss' => config('app.url'), // Issuer
            'sub' => $authUser['id'],         // Subject (User ID)
            'iat' => $issuedAt,         // Issued at
            'exp' => $expirationTime,   // Expiration time
            // Add any custom claims you need below:
            'email' => $authUser['name'],
        ];


        $jwt = JWT::encode($payload, $privateKey, 'RS256');

        $url = $this->resolveBaseUrl() . '/api/v1/chat';
        $key = $this->resolveApiKey();

        $pending = Http::timeout($this->timeout)->acceptJson();
        if ($key !== '') {
            $pending = $pending->withHeaders([
                'X-API-Key' => $key,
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

    public function resolveApiKey(): string
    {
        $path = trim((string) ($this->publicKeyPath ?? ''));
        if ($path !== '') {
            $resolvedPath = $this->resolveFilePath($path);

            if (! is_file($resolvedPath)) {
                throw new RuntimeException(sprintf('Chatbot Gateway key file not found at [%s].', $resolvedPath));
            }

            $contents = file_get_contents($resolvedPath);
            if ($contents === false || trim($contents) === '') {
                throw new RuntimeException(sprintf('Chatbot Gateway key file [%s] is empty or unreadable.', $resolvedPath));
            }

            return trim($contents);
        }

        $inlineKey = trim((string) ($this->apiKey ?? ''));
        if ($inlineKey !== '') {
            return $inlineKey;
        }

        throw new RuntimeException('Chatbot Gateway key path is not configured (CHATBOT_UI_PUBLIC_KEY_PATH).');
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

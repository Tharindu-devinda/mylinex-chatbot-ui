<?php

namespace Mylinex\ChatbotUi\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Mylinex\ChatbotUi\Services\AiCoreClient;
use RuntimeException;

class ChatController
{
    public function __invoke(Request $request, AiCoreClient $aiCoreClient): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['detail' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
        ]);

        $message = trim($validated['message']);
        if ($message === '') {
            return response()->json([
                'detail' => 'Message cannot be empty.',
            ], 422);
        }

        $authUser = [
            'id' => $user->getAuthIdentifier(),
            'billing_account_id' => data_get($user, 'billing_account_id'),
            'corporation_id' => data_get($user, 'corporation_id'),
            'department_id' => data_get($user, 'department_id'),
            'email' => data_get($user, 'email'),
            'name' => data_get($user, 'name'),
        ];

        try {
            $upstream = $aiCoreClient->sendMessage($message, $authUser);
        } catch (ConnectionException $exception) {
            Log::warning('Could not connect to the Chatbot Gateway.', [
                'exception' => $exception,
            ]);

            return response()->json([
                'detail' => 'Cannot connect to Chatbot Gateway.',
            ], 502);
        } catch (RuntimeException $exception) {
            Log::error('Could not prepare or send the Chatbot Gateway request.', [
                'exception' => $exception,
            ]);

            return response()->json([
                'detail' => 'Chatbot Gateway request could not be completed.',
            ], 500);
        }

        $decoded = $upstream->json();
        $status = $upstream->status();

        if (is_array($decoded)) {
            return response()->json($decoded, $status);
        }

        return response()->json([
            'detail' => sprintf('Chatbot Gateway returned HTTP %d.', $status),
        ], $status >= 400 ? $status : 502);
    }
}

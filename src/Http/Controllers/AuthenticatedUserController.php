<?php

namespace Mylinex\ChatbotUi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthenticatedUserController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        return response()->json([
            'authuser' => [
                'id' => $user->getAuthIdentifier(),
                'name' => data_get($user, 'name'),
            ],
        ]);
    }
}

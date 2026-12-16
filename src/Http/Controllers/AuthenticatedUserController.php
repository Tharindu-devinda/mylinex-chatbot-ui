<?php

namespace Mylinex\ChatbotUi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthenticatedUserController
{
    public function __invoke(): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['detail' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'authuser' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
        ]);
    }
}

<?php

return [
    'api_base_url' => env('CHATBOT_UI_API_BASE_URL'),
    'private_key_path' => env('CHATBOT_UI_PRIVATE_KEY_PATH'),
    'timeout' => (int) env('CHATBOT_UI_TIMEOUT', 30),
    'jwt_ttl_seconds' => (int) env('CHATBOT_UI_JWT_TTL_SECONDS', 300),
];

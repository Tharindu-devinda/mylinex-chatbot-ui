<?php

return [
    'api_base_url' => env('CHATBOT_UI_API_BASE_URL'),
    'gateway_port' => env('CHATBOT_UI_GATEWAY_PORT', env('AI_CORE_PORT')),
    'private_key_path' => env('CHATBOT_UI_PRIVATE_KEY_PATH'),
    'api_key' => env('CHATBOT_UI_API_KEY'),
    'timeout' => (int) env('CHATBOT_UI_TIMEOUT', 30),
];

<?php

return [
    'api_base_url' => env('CHATBOT_UI_API_BASE_URL'),
    'private_key_path' => env('CHATBOT_UI_PRIVATE_KEY_PATH'),
    'timeout' => (int) env('CHATBOT_UI_TIMEOUT', 30),
];

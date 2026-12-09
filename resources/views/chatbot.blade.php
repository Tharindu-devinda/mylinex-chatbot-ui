<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'AI Assistant' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    @if (file_exists(public_path('vendor/chatbot-ui/css/style.css')))
        <link rel="stylesheet" href="{{ asset('vendor/chatbot-ui/css/style.css') }}">
    @elseif (! empty($chatbotInlineCss))
        <style>{!! $chatbotInlineCss !!}</style>
    @endif
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
</head>
<body class="chatbot-demo">
    <x-chatbot-ui::chatbot
        :api-base-url="$apiBaseUrl ?? config('chatbot-ui.api_base_url', 'http://127.0.0.1:8002')"
        :title="$title ?? 'AI Assistant'"
        :welcome-title="$welcomeTitle ?? 'Hello! How can I help you today?'"
        :welcome-message="$welcomeMessage ?? 'You can ask me questions about campaign number analysis, explainable AI diagnoses, or system event logs.'"
        :placeholder="$placeholder ?? 'Type a message or ask a question...'"
        :api-key="$apiKey ?? null"
        :tenant-name="$tenantName ?? 'Super Admin'"
        :include-assets="false"
    />

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @if (file_exists(public_path('vendor/chatbot-ui/js/chat.js')))
        <script src="{{ asset('vendor/chatbot-ui/js/chat.js') }}"></script>
    @elseif (! empty($chatbotInlineJs))
        <script>{!! $chatbotInlineJs !!}</script>
    @endif
</body>
</html>

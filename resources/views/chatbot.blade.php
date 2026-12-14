<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'AI Assistant' }}</title>
    <link rel="stylesheet" href="{{ route('chatbot-ui.assets', ['asset' => 'font-awesome/font-awesome.min.css']) }}">
    <link rel="stylesheet" href="{{ route('chatbot-ui.assets', ['asset' => 'chatbot.css']) }}">
    <script src="{{ route('chatbot-ui.assets', ['asset' => 'marked.js']) }}"></script>
</head>
<body class="chatbot-demo">
    <x-chatbot-ui::chatbot
        :api-base-url="$apiBaseUrl ?? config('chatbot-ui.api_base_url')"
        :title="$title ?? 'AI Assistant'"
        :welcome-title="$welcomeTitle ?? 'Hello! How can I help you today?'"
        :welcome-message="$welcomeMessage ?? 'You can ask me questions about campaign number analysis, explainable AI diagnoses, or system event logs.'"
        :placeholder="$placeholder ?? 'Type a message or ask a question...'"
        :api-key="$apiKey ?? null"
        :include-assets="false"
    />

    <script src="{{ route('chatbot-ui.assets', ['asset' => 'chatbot.js']) }}"></script>
</body>
</html>

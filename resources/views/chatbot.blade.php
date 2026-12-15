<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'AI Assistant' }}</title>
    @if (! empty($chatbotInlineCss))
        <style>{!! $chatbotInlineCss !!}</style>
    @endif
    @if (! empty($chatbotInlineMarkedJs))
        <script>{!! $chatbotInlineMarkedJs !!}</script>
    @endif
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

    @if (! empty($chatbotInlineJs))
        <script>{!! $chatbotInlineJs !!}</script>
    @endif
</body>
</html>

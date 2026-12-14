@props([
    'apiBaseUrl' => config('chatbot-ui.api_base_url'),
    'title' => 'AI Assistant',
    'welcomeTitle' => 'Hello! How can I help you today?',
    'welcomeMessage' => 'You can ask me questions about campaign number analysis, explainable AI diagnoses, or system event logs.',
    'placeholder' => 'Type a message or ask a question...',
    'apiKey' => null,
    'includeAssets' => true,
])

@if ($includeAssets)
    @once
        <link rel="stylesheet" href="{{ route('chatbot-ui.assets', ['asset' => 'font-awesome/font-awesome.min.css']) }}">
        <link rel="stylesheet" href="{{ route('chatbot-ui.assets', ['asset' => 'chatbot.css']) }}">
        <script src="{{ route('chatbot-ui.assets', ['asset' => 'marked.js']) }}"></script>
    @endonce
@endif

<div
    id="chatbotRoot"
    data-user-url="{{ route('chatbot-ui.user') }}"
    {{ $attributes->merge(['class' => 'chatbot-widget']) }}
>
    <button
        type="button"
        id="chatbotToggle"
        class="chatbot-launcher"
        aria-label="Open chat"
        aria-expanded="false"
        aria-controls="chatbotPanel"
    >
        <i class="fa fa-comments" aria-hidden="true"></i>
    </button>

    <section id="chatbotPanel" class="chatbot-panel" aria-label="{{ $title }}" hidden>
        <header class="chatbot-header">
            <div class="chatbot-brand">
                <div class="brand-icon">
                    <i class="fa fa-user-circle" aria-hidden="true"></i>
                </div>
                <div class="chatbot-brand-copy">
                    <h2 class="chatbot-title">{{ $title }}</h2>
                    <div class="chatbot-connection">
                        <span id="connectionDot" class="status-dot online"></span>
                        <small id="connectionText" class="status-text">Connected</small>
                    </div>
                </div>
            </div>
            <div class="chatbot-actions">
                <button type="button" class="chatbot-action-button" onclick="clearChat()" title="Clear conversation" aria-label="Clear conversation">
                    <i class="fa fa-trash" aria-hidden="true"></i>
                </button>
                <button type="button" id="chatbotClose" class="chatbot-action-button" title="Close chat" aria-label="Close chat">
                    <i class="fa fa-times" aria-hidden="true"></i>
                </button>
            </div>
        </header>

        <main class="chatbot-window">
            <div class="chat-feed-wrapper" id="chatFeed">
                <div class="message message-bot">
                    <div class="avatar-bot">
                        <i class="fa fa-user-circle" aria-hidden="true"></i>
                    </div>
                    <div class="chat-bubble-bot">
                        <div class="welcome-title">{{ $welcomeTitle }}</div>
                        <div class="welcome-message">{{ $welcomeMessage }}</div>
                    </div>
                </div>
            </div>

            <div id="typingIndicator" class="typing-indicator-wrapper" role="status" hidden>
                <span class="typing-indicator-dot" aria-hidden="true"></span>
                <span>Thinking and analyzing...</span>
            </div>

            <div class="chat-input-wrapper">
                <form id="chatForm" onsubmit="handleFormSubmit(event)" class="chat-form">
                    <input
                        type="text"
                        id="messageInput"
                        class="chat-input"
                        placeholder="{{ $placeholder }}"
                        autocomplete="off"
                        required
                    />
                    <button type="submit" id="sendBtn" class="chat-send-button" aria-label="Send message">
                        <i class="fa fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </main>
    </section>

    <input type="hidden" id="apiBaseUrl" value="{{ $apiBaseUrl }}">
    @if (! empty($apiKey))
        <input type="hidden" id="chatbotApiKey" value="{{ $apiKey }}">
    @endif
</div>

@if ($includeAssets)
    @once
        <script src="{{ route('chatbot-ui.assets', ['asset' => 'chatbot.js']) }}"></script>
    @endonce
@endif

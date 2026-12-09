@props([
    'apiBaseUrl' => config('chatbot-ui.api_base_url', 'http://127.0.0.1:8002'),
    'title' => 'AI Assistant',
    'welcomeTitle' => 'Hello! How can I help you today?',
    'welcomeMessage' => 'You can ask me questions about campaign number analysis, explainable AI diagnoses, or system event logs.',
    'placeholder' => 'Type a message or ask a question...',
    'apiKey' => null,
    'tenantName' => 'Super Admin',
    'includeAssets' => true,
])

@if ($includeAssets)
    @once
        @if (file_exists(public_path('vendor/chatbot-ui/css/style.css')))
            <link rel="stylesheet" href="{{ asset('vendor/chatbot-ui/css/style.css') }}">
        @elseif (! empty($chatbotInlineCss))
            <style>{!! $chatbotInlineCss !!}</style>
        @endif
        <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    @endonce
@endif

<div
    id="chatbotRoot"
    data-tenant-name="{{ $tenantName }}"
    {{ $attributes->merge(['class' => 'chatbot-widget']) }}
>
    <button
        type="button"
        id="chatbotToggle"
        class="chatbot-launcher bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow"
        aria-label="Open chat"
        aria-expanded="false"
        aria-controls="chatbotPanel"
    >
        <i class="bi bi-chat-dots-fill fs-4"></i>
    </button>

    <section id="chatbotPanel" class="chatbot-panel d-none" aria-label="{{ $title }}">
        <nav class="navbar navbar-expand navbar-white bg-white border-bottom shadow-sm px-3 py-2 flex-shrink-0">
            <div class="container-fluid">
                <div class="d-flex align-items-center gap-2">
                    <div class="brand-icon bg-primary text-white rounded-circle d-flex align-items-center justify-content-center">
                        <i class="bi bi-robot fs-5"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold text-dark">{{ $title }}</h6>
                        <div class="d-flex align-items-center gap-1">
                            <span id="connectionDot" class="status-dot online"></span>
                            <small id="connectionText" class="text-muted status-text">Connected</small>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary border-0" onclick="clearChat()" title="Clear conversation" aria-label="Clear conversation">
                        <i class="bi bi-trash3"></i>
                    </button>
                    <button type="button" id="chatbotClose" class="btn btn-sm btn-outline-secondary border-0" title="Close chat" aria-label="Close chat">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
        </nav>

        <main class="chatbot-window flex-grow-1 overflow-hidden d-flex flex-column">
            <div class="chat-feed-wrapper flex-grow-1 overflow-auto p-3" id="chatFeed">
                <div class="d-flex flex-row justify-content-start mb-3 message-bot">
                    <div class="avatar-bot me-2">
                        <i class="bi bi-robot"></i>
                    </div>
                    <div class="chat-bubble-bot">
                        <div class="fw-semibold text-dark mb-1">{{ $welcomeTitle }}</div>
                        <div class="text-muted small">{{ $welcomeMessage }}</div>
                    </div>
                </div>
            </div>

            <div id="typingIndicator" class="typing-indicator-wrapper d-none">
                <span class="spinner-grow spinner-grow-sm text-primary me-2" role="status"></span>
                <span class="text-muted small">Thinking and analyzing...</span>
            </div>

            <div class="chat-input-wrapper p-3 pt-2 border-top">
                <form id="chatForm" onsubmit="handleFormSubmit(event)" class="d-flex align-items-center gap-2">
                    <div class="input-group">
                        <input
                            type="text"
                            id="messageInput"
                            class="form-control chat-input"
                            placeholder="{{ $placeholder }}"
                            autocomplete="off"
                            required
                        />
                        <button type="submit" id="sendBtn" class="btn btn-primary px-3 d-flex align-items-center gap-2">
                            <i class="bi bi-send-fill"></i>
                        </button>
                    </div>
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
        @if (file_exists(public_path('vendor/chatbot-ui/js/chat.js')))
            <script src="{{ asset('vendor/chatbot-ui/js/chat.js') }}"></script>
        @elseif (! empty($chatbotInlineJs))
            <script>{!! $chatbotInlineJs !!}</script>
        @endif
    @endonce
@endif

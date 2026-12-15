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
    @once('chatbot-ui-head-assets')
        @if (! empty($chatbotInlineCss))
            <style>{!! $chatbotInlineCss !!}</style>
        @endif
        @if (! empty($chatbotInlineMarkedJs))
            <script>{!! $chatbotInlineMarkedJs !!}</script>
        @endif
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
        <span class="chatbot-icon chatbot-icon-message chatbot-icon-launcher" aria-hidden="true"></span>
    </button>

    <section id="chatbotPanel" class="chatbot-panel" aria-label="{{ $title }}" hidden>
        <header class="chatbot-header">
            <div class="chatbot-brand">
                <div class="brand-icon">
                    <span class="chatbot-icon chatbot-icon-bot" aria-hidden="true"></span>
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
                <button type="button" id="chatbotClear" class="chatbot-action-button" title="Clear conversation" aria-label="Clear conversation">
                    <span class="chatbot-icon chatbot-icon-trash" aria-hidden="true"></span>
                </button>
                <button type="button" id="chatbotClose" class="chatbot-action-button" title="Close chat" aria-label="Close chat">
                    <span class="chatbot-icon chatbot-icon-close" aria-hidden="true"></span>
                </button>
            </div>
        </header>

        <main class="chatbot-window">
            <div class="chat-feed-wrapper" id="chatFeed">
                <div class="message message-bot">
                    <div class="avatar-bot">
                        <span class="chatbot-icon chatbot-icon-bot" aria-hidden="true"></span>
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
                <form id="chatForm" class="chat-form">
                    <input
                        type="text"
                        id="messageInput"
                        class="chat-input"
                        placeholder="{{ $placeholder }}"
                        autocomplete="off"
                        required
                    />
                    <button type="submit" id="sendBtn" class="chat-send-button" aria-label="Send message">
                        <span class="chatbot-icon chatbot-icon-send" aria-hidden="true"></span>
                    </button>
                </form>
            </div>
        </main>
    </section>

    <template id="chatbotUserMessageTemplate">
        <div class="message message-user">
            <div class="chat-bubble-user">
                <div class="user-message-text"></div>
            </div>
            <div class="avatar-user"></div>
        </div>
    </template>

    <template id="chatbotBotMessageTemplate">
        <div class="message message-bot">
            <div class="avatar-bot">
                <span class="chatbot-icon chatbot-icon-bot" aria-hidden="true"></span>
            </div>
            <div class="chat-bubble-bot">
                <div class="chat-content-body"></div>
            </div>
        </div>
    </template>

    <template id="chatbotSuggestionsTemplate">
        <div class="suggestions">
            <small class="suggestions-label">Suggested:</small>
        </div>
    </template>

    <template id="chatbotSuggestionChipTemplate">
        <button type="button" class="suggestion-chip"></button>
    </template>

    <template id="chatbotErrorMessageTemplate">
        <div class="message message-bot message-error">
            <div class="avatar-bot avatar-error">
                <span class="chatbot-icon chatbot-icon-error" aria-hidden="true"></span>
            </div>
            <div class="chat-bubble-bot">
                <strong>Error</strong>
                <div class="small-text error-message-text"></div>
            </div>
        </div>
    </template>

    <template id="chatbotClearedMessageTemplate">
        <div class="message message-bot">
            <div class="avatar-bot">
                <span class="chatbot-icon chatbot-icon-bot" aria-hidden="true"></span>
            </div>
            <div class="chat-bubble-bot">
                <div class="welcome-title">Chat Cleared</div>
                <div class="small-text">{{ $welcomeMessage }}</div>
            </div>
        </div>
    </template>

    <input type="hidden" id="apiBaseUrl" value="{{ $apiBaseUrl }}">
    @if (! empty($apiKey))
        <input type="hidden" id="chatbotApiKey" value="{{ $apiKey }}">
    @endif
</div>

@if ($includeAssets)
    @once('chatbot-ui-scripts')
        @if (! empty($chatbotInlineJs))
            <script>{!! $chatbotInlineJs !!}</script>
        @endif
    @endonce
@endif

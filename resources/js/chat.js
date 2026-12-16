let currentUserName = "";

function getChatbotConfig() {
    const root = document.getElementById("chatbotRoot");
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');

    return {
        userName: root && root.dataset.userName ? root.dataset.userName : "",
        chatUrl: root && root.dataset.chatUrl ? root.dataset.chatUrl : "/chatbot-ui/chat",
        csrfToken: (root && root.dataset.csrfToken)
            ? root.dataset.csrfToken
            : (csrfMeta ? csrfMeta.getAttribute("content") || "" : ""),
    };
}

function cloneTemplate(templateId) {
    const template = document.getElementById(templateId);
    if (!template || !template.content || !template.content.firstElementChild) {
        return null;
    }
    return template.content.firstElementChild.cloneNode(true);
}

document.addEventListener("DOMContentLoaded", () => {
    const config = getChatbotConfig();
    currentUserName = config.userName;

    const toggle = document.getElementById("chatbotToggle");
    const close = document.getElementById("chatbotClose");
    const clear = document.getElementById("chatbotClear");
    const form = document.getElementById("chatForm");
    const feed = document.getElementById("chatFeed");

    if (toggle) toggle.addEventListener("click", () => toggleChat());
    if (close) close.addEventListener("click", () => toggleChat(false));
    if (clear) clear.addEventListener("click", () => clearChat());
    if (form) form.addEventListener("submit", handleFormSubmit);
    if (feed) {
        feed.addEventListener("click", (event) => {
            const chip = event.target.closest(".suggestion-chip");
            if (chip && chip.dataset.prompt) {
                sendPrompt(chip.dataset.prompt);
            }
        });
    }

    document.addEventListener("keydown", (event) => {
        if (event.key !== "Escape") return;
        const panel = document.getElementById("chatbotPanel");
        if (panel && !panel.hidden) {
            toggleChat(false);
        }
    });
});

function toggleChat(forceOpen) {
    const panel = document.getElementById("chatbotPanel");
    const toggle = document.getElementById("chatbotToggle");
    if (!panel || !toggle) return;

    const isOpen = forceOpen === undefined ? panel.hidden : forceOpen;
    if (panel.hidden === !isOpen) return;

    panel.hidden = !isOpen;
    toggle.setAttribute("aria-expanded", String(isOpen));
    toggle.setAttribute("aria-label", isOpen ? "Close chat" : "Open chat");

    if (isOpen) {
        const msgInput = document.getElementById("messageInput");
        if (msgInput) msgInput.focus();
    } else {
        toggle.focus();
    }
}

function handleFormSubmit(e) {
    e.preventDefault();
    const input = document.getElementById("messageInput");
    const msg = input.value.trim();
    if (!msg) return;
    input.value = "";
    sendChatMessage(msg);
}

function sendPrompt(text) {
    sendChatMessage(text);
}

function appendUserMessage(query) {
    const feed = document.getElementById("chatFeed");
    const userNode = cloneTemplate("chatbotUserMessageTemplate");
    if (!feed || !userNode) return;

    const userInitial = currentUserName ? currentUserName.charAt(0).toUpperCase() : "U";
    const textEl = userNode.querySelector(".user-message-text");
    const avatarEl = userNode.querySelector(".avatar-user");

    if (textEl) textEl.textContent = query;
    if (avatarEl) avatarEl.textContent = userInitial;

    feed.appendChild(userNode);
    feed.scrollTop = feed.scrollHeight;
}

async function sendChatMessage(query) {
    const feed = document.getElementById("chatFeed");
    const typing = document.getElementById("typingIndicator");
    const sendBtn = document.getElementById("sendBtn");
    const { chatUrl, csrfToken } = getChatbotConfig();

    appendUserMessage(query);

    if (typing) typing.hidden = false;
    if (sendBtn) sendBtn.disabled = true;
    if (feed) feed.scrollTop = feed.scrollHeight;

    try {
        const headers = {
            "Accept": "application/json",
            "Content-Type": "application/json",
            "X-Requested-With": "XMLHttpRequest"
        };
        if (csrfToken) {
            headers["X-CSRF-TOKEN"] = csrfToken;
        }

        const res = await fetch(chatUrl, {
            method: "POST",
            credentials: "same-origin",
            headers: headers,
            body: JSON.stringify({ message: query })
        });

        let data = null;
        try {
            data = await res.json();
        } catch (parseErr) {
            data = null;
        }

        if (typing) typing.hidden = true;

        if (res.status === 401) {
            renderErrorMessage((data && (data.detail || data.message)) || "Authentication required. Please sign in and try again.");
            return;
        }

        if (res.status === 419) {
            renderErrorMessage("Session expired. Please refresh the page and try again.");
            return;
        }

        if (!res.ok || !data) {
            renderErrorMessage((data && (data.detail || data.message)) || `Chatbot service returned HTTP ${res.status}.`);
            return;
        }

        renderBotResponse(data);

    } catch (err) {
        if (typing) typing.hidden = true;
        renderErrorMessage("Cannot reach the application chat endpoint.");
    } finally {
        if (sendBtn) sendBtn.disabled = false;
    }
}

function buildSuggestionsNode(suggestions) {
    const suggestionsNode = cloneTemplate("chatbotSuggestionsTemplate");
    if (!suggestionsNode) return null;

    suggestions.forEach((suggestion) => {
        const chipNode = cloneTemplate("chatbotSuggestionChipTemplate");
        if (!chipNode) return;

        const text = String(suggestion);
        chipNode.dataset.prompt = text;
        chipNode.textContent = text;
        suggestionsNode.appendChild(chipNode);
    });

    return suggestionsNode;
}

function appendPlainTextWithLineBreaks(container, text) {
    const lines = String(text).split("\n");
    lines.forEach((line, index) => {
        if (index > 0) {
            container.appendChild(document.createElement("br"));
        }
        container.appendChild(document.createTextNode(line));
    });
}

function renderBotResponse(res) {
    const feed = document.getElementById("chatFeed");
    const botNode = cloneTemplate("chatbotBotMessageTemplate");
    if (!feed || !botNode) return;

    const payload = res.data || {};
    const bubbleEl = botNode.querySelector(".chat-bubble-bot");
    const contentBody = botNode.querySelector(".chat-content-body");

    const formattedContent = payload.content || "Analysis complete.";
    if (contentBody) {
        if (typeof marked !== "undefined" && marked.parse) {
            try {
                contentBody.innerHTML = sanitizeHtml(marked.parse(formattedContent));
            } catch (e) {
                appendPlainTextWithLineBreaks(contentBody, formattedContent);
            }
        } else {
            appendPlainTextWithLineBreaks(contentBody, formattedContent);
        }
    }

    if (bubbleEl && Array.isArray(payload.suggestions) && payload.suggestions.length > 0) {
        const suggestionsNode = buildSuggestionsNode(payload.suggestions);
        if (suggestionsNode) {
            bubbleEl.appendChild(suggestionsNode);
        }
    }

    feed.appendChild(botNode);
    feed.scrollTop = feed.scrollHeight;
}

function renderErrorMessage(msg) {
    const feed = document.getElementById("chatFeed");
    const errorNode = cloneTemplate("chatbotErrorMessageTemplate");
    if (!feed || !errorNode) return;

    const textEl = errorNode.querySelector(".error-message-text");
    if (textEl) textEl.textContent = msg;

    feed.appendChild(errorNode);
    feed.scrollTop = feed.scrollHeight;
}

function clearChat() {
    const feed = document.getElementById("chatFeed");
    const clearedNode = cloneTemplate("chatbotClearedMessageTemplate");
    if (!feed || !clearedNode) return;

    feed.replaceChildren(clearedNode);
}

function sanitizeHtml(html) {
    const doc = new DOMParser().parseFromString(html, "text/html");
    const blockedTags = ["script", "style", "iframe", "object", "embed", "link", "meta", "base", "form"];

    doc.querySelectorAll(blockedTags.join(",")).forEach((el) => el.remove());

    doc.body.querySelectorAll("*").forEach((el) => {
        for (const attr of Array.from(el.attributes)) {
            const name = attr.name.toLowerCase();
            const value = attr.value.trim().toLowerCase();

            if (name.startsWith("on") || name === "srcdoc") {
                el.removeAttribute(attr.name);
                continue;
            }

            if ((name === "href" || name === "src" || name === "xlink:href")
                && (value.startsWith("javascript:") || value.startsWith("vbscript:") || value.startsWith("data:text/html"))) {
                el.removeAttribute(attr.name);
            }
        }
    });

    return doc.body.innerHTML;
}

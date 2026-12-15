let currentUserName = "";

function getApiBaseUrl() {
    const input = document.getElementById("apiBaseUrl");
    let url = (input && input.value.trim()) ? input.value.trim() : window.location.origin;
    if (url.endsWith("/")) {
        url = url.slice(0, -1);
    }
    return url;
}

function getOptionalApiKey() {
    const input = document.getElementById("chatbotApiKey");
    return (input && input.value.trim()) ? input.value.trim() : "";
}

function cloneTemplate(templateId) {
    const template = document.getElementById(templateId);
    if (!template || !template.content || !template.content.firstElementChild) {
        return null;
    }
    return template.content.firstElementChild.cloneNode(true);
}

document.addEventListener("DOMContentLoaded", () => {
    const root = document.getElementById("chatbotRoot");
    if (root && root.dataset.userUrl) {
        loadCurrentUserName(root.dataset.userUrl)
            .catch((error) => console.error("Could not load the authenticated user's name.", error));
    }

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

    checkServiceHealth();
    setInterval(checkServiceHealth, 15000);

    document.addEventListener("keydown", (event) => {
        if (event.key !== "Escape") return;
        const panel = document.getElementById("chatbotPanel");
        if (panel && !panel.hidden) {
            toggleChat(false);
        }
    });
});

async function loadCurrentUserName(userUrl) {
    const response = await fetch(userUrl, {
        headers: {
            "Accept": "application/json"
        }
    });

    if (response.status === 401) return;
    if (!response.ok) {
        throw new Error(`User endpoint returned HTTP ${response.status}.`);
    }

    const contentType = response.headers.get("Content-Type") || "";
    if (!contentType.includes("application/json")) return;

    const data = await response.json();
    if (data.authuser && typeof data.authuser.name === "string") {
        currentUserName = data.authuser.name;
    }
}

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

async function checkServiceHealth() {
    const baseUrl = getApiBaseUrl();
    try {
        const res = await fetch(`${baseUrl}/health`);
        updateConnectionStatus(res.ok, res.ok ? "Connected" : "Service Error");
    } catch (e) {
        updateConnectionStatus(false, "Disconnected");
    }
}

function updateConnectionStatus(isOnline, text) {
    const dot = document.getElementById("connectionDot");
    const txt = document.getElementById("connectionText");
    if (dot) dot.className = `status-dot ${isOnline ? "online" : "offline"}`;
    if (txt) {
        txt.textContent = text;
        txt.className = `status-text ${isOnline ? "status-text-online" : "status-text-offline"}`;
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
    const baseUrl = getApiBaseUrl();

    appendUserMessage(query);

    if (typing) typing.hidden = false;
    if (sendBtn) sendBtn.disabled = true;
    if (feed) feed.scrollTop = feed.scrollHeight;

    try {
        const headers = {
            "Content-Type": "application/json"
        };
        const apiKey = getOptionalApiKey();
        if (apiKey) {
            headers["X-API-Key"] = apiKey;
        }

        const res = await fetch(`${baseUrl}/api/v1/chat`, {
            method: "POST",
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
            renderErrorMessage((data && data.detail) || "Authentication Failed.");
            return;
        }

        if (!res.ok || !data) {
            renderErrorMessage((data && (data.detail || data.message)) || `Chatbot Gateway returned HTTP ${res.status}.`);
            return;
        }

        renderBotResponse(data);

    } catch (err) {
        if (typing) typing.hidden = true;
        renderErrorMessage("Cannot connect to Chatbot Gateway at " + baseUrl + ".");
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

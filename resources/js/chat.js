let currentUserName = "";

const BOT_AVATAR_ICON = `<span class="chatbot-icon chatbot-icon-bot" aria-hidden="true"></span>`;
const SITEMAP_ICON = `<span class="chatbot-icon chatbot-icon-sitemap" aria-hidden="true"></span>`;
const ERROR_ICON = `<span class="chatbot-icon chatbot-icon-error" aria-hidden="true"></span>`;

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
    if (dot) dot.className = `status-dot ${isOnline ? 'online' : 'offline'}`;
    if (txt) {
        txt.textContent = text;
        txt.className = `status-text ${isOnline ? 'status-text-online' : 'status-text-offline'}`;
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

async function sendChatMessage(query) {
    const feed = document.getElementById("chatFeed");
    const typing = document.getElementById("typingIndicator");
    const sendBtn = document.getElementById("sendBtn");
    const baseUrl = getApiBaseUrl();

    const userDiv = document.createElement("div");
    userDiv.className = "message message-user";
    const userInitial = currentUserName ? currentUserName.charAt(0).toUpperCase() : "U";
    userDiv.innerHTML = `
        <div class="chat-bubble-user">
            <div>${escapeHtml(query)}</div>
        </div>
        <div class="avatar-user">${escapeHtml(userInitial)}</div>
    `;
    feed.appendChild(userDiv);
    feed.scrollTop = feed.scrollHeight;

    if (typing) typing.hidden = false;
    if (sendBtn) sendBtn.disabled = true;
    feed.scrollTop = feed.scrollHeight;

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

function renderBotResponse(res) {
    const feed = document.getElementById("chatFeed");
    const botDiv = document.createElement("div");
    botDiv.className = "message message-bot";

    const payload = res.data || {};

    let xaiHtml = "";
    if (res.xai_diagnosis && res.xai_diagnosis.prediction) {
        const xai = res.xai_diagnosis;
        const isFail = String(xai.prediction).toLowerCase().includes("fail");
        const alertClass = isFail ? "xai-prediction-fail" : "xai-prediction-success";
        const confidenceText = typeof xai.confidence === "number" && Number.isFinite(xai.confidence)
            ? ` (${(xai.confidence * 100).toFixed(1)}% confidence)`
            : "";

        let factorsList = "";
        if (xai.top_factors && xai.top_factors.length > 0) {
            factorsList = xai.top_factors.map(f =>
                `<li><strong>${escapeHtml(String(f.feature))}:</strong> ${escapeHtml(String(f.value))} <span class="factor-impact">Impact: ${escapeHtml(String(f.importance || f.shap_impact || 'Primary'))}</span></li>`
            ).join("");
        }

        xaiHtml = `
            <div class="xai-badge-container">
                <div class="xai-header">
                    <span class="xai-heading">${SITEMAP_ICON} Explainable AI Decision Tree</span>
                    <span class="xai-prediction ${alertClass}">${escapeHtml(String(xai.prediction).toUpperCase())}${escapeHtml(confidenceText)}</span>
                </div>
                <div class="xai-root-cause"><strong>Root Cause:</strong> ${escapeHtml(xai.root_cause || 'Pattern identified')}</div>
                ${factorsList ? `<ul class="xai-factors">${factorsList}</ul>` : ''}
            </div>
        `;
    }

    let suggestionsHtml = "";
    if (Array.isArray(payload.suggestions) && payload.suggestions.length > 0) {
        suggestionsHtml = `
            <div class="suggestions">
                <small class="suggestions-label">Suggested:</small>
                ${payload.suggestions.map(s => `<button type="button" class="suggestion-chip" data-prompt="${escapeHtml(String(s))}">${escapeHtml(String(s))}</button>`).join("")}
            </div>
        `;
    }

    let formattedContent = payload.content || "Analysis complete.";
    if (typeof marked !== "undefined" && marked.parse) {
        try {
            formattedContent = sanitizeHtml(marked.parse(formattedContent));
        } catch (e) {
            formattedContent = escapeHtml(formattedContent).replace(/\n/g, "<br/>");
        }
    } else {
        formattedContent = escapeHtml(formattedContent).replace(/\n/g, "<br/>");
    }

    botDiv.innerHTML = `
        <div class="avatar-bot">
            ${BOT_AVATAR_ICON}
        </div>
        <div class="chat-bubble-bot">
            ${xaiHtml}
            <div class="chat-content-body">
                ${formattedContent}
            </div>
            ${suggestionsHtml}
        </div>
    `;

    feed.appendChild(botDiv);
    feed.scrollTop = feed.scrollHeight;
}

function renderErrorMessage(msg) {
    const feed = document.getElementById("chatFeed");
    const div = document.createElement("div");
    div.className = "message message-bot message-error";
    div.innerHTML = `
        <div class="avatar-bot avatar-error">
            ${ERROR_ICON}
        </div>
        <div class="chat-bubble-bot">
            <strong>Error</strong>
            <div class="small-text">${escapeHtml(msg)}</div>
        </div>
    `;
    feed.appendChild(div);
    feed.scrollTop = feed.scrollHeight;
}

function clearChat() {
    const feed = document.getElementById("chatFeed");
    const root = document.getElementById("chatbotRoot");
    const welcomeMessage = (root && root.dataset.welcomeMessage)
        ? root.dataset.welcomeMessage
        : "You can ask a question about campaign number analysis, explainable AI diagnoses, or system event logs.";

    feed.innerHTML = `
        <div class="message message-bot">
            <div class="avatar-bot">
                ${BOT_AVATAR_ICON}
            </div>
            <div class="chat-bubble-bot">
                <div class="welcome-title">Chat Cleared</div>
                <div class="small-text">${escapeHtml(welcomeMessage)}</div>
            </div>
        </div>
    `;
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

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}

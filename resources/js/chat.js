let currentTenant = { name: "Super Admin", customer_id: 1, role: "admin" };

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
    if (root && root.dataset.tenantName) {
        currentTenant.name = root.dataset.tenantName;
    }

    const toggle = document.getElementById("chatbotToggle");
    const close = document.getElementById("chatbotClose");
    if (toggle) toggle.addEventListener("click", () => toggleChat());
    if (close) close.addEventListener("click", () => toggleChat(false));

    checkServiceHealth();
    setInterval(checkServiceHealth, 15000);

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") toggleChat(false);
    });
});

function toggleChat(forceOpen) {
    const panel = document.getElementById("chatbotPanel");
    const toggle = document.getElementById("chatbotToggle");
    if (!panel || !toggle) return;

    const isOpen = forceOpen === undefined ? panel.classList.contains("d-none") : forceOpen;
    panel.classList.toggle("d-none", !isOpen);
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
        txt.className = `status-text ${isOnline ? 'text-success' : 'text-danger'}`;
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
    const baseUrl = getApiBaseUrl();

    const userDiv = document.createElement("div");
    userDiv.className = "d-flex flex-row justify-content-end mb-3 message-user";
    const userInitial = currentTenant ? currentTenant.name.charAt(0).toUpperCase() : "U";
    userDiv.innerHTML = `
        <div class="chat-bubble-user">
            <div>${escapeHtml(query)}</div>
        </div>
        <div class="avatar-user ms-2">${escapeHtml(userInitial)}</div>
    `;
    feed.appendChild(userDiv);
    feed.scrollTop = feed.scrollHeight;

    if (typing) typing.classList.remove("d-none");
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

        const data = await res.json();
        if (typing) typing.classList.add("d-none");

        if (res.status === 401) {
            renderErrorMessage(data.detail || "Authentication Failed.");
            return;
        }

        renderBotResponse(data);

    } catch (err) {
        if (typing) typing.classList.add("d-none");
        renderErrorMessage("Cannot connect to Chatbot Gateway at " + baseUrl + ".");
    }
}

function renderBotResponse(res) {
    const feed = document.getElementById("chatFeed");
    const botDiv = document.createElement("div");
    botDiv.className = "d-flex flex-row justify-content-start mb-3 message-bot";

    const payload = res.data || {};

    let xaiHtml = "";
    if (res.xai_diagnosis && res.xai_diagnosis.prediction) {
        const xai = res.xai_diagnosis;
        const isFail = xai.prediction.toLowerCase().includes("fail");
        const alertClass = isFail ? "border-danger text-danger bg-danger-subtle" : "border-success text-success bg-success-subtle";

        let factorsList = "";
        if (xai.top_factors && xai.top_factors.length > 0) {
            factorsList = xai.top_factors.map(f =>
                `<li><strong>${escapeHtml(String(f.feature))}:</strong> ${escapeHtml(String(f.value))} <span class="badge bg-secondary-subtle text-dark ms-1">Impact: ${escapeHtml(String(f.importance || f.shap_impact || 'Primary'))}</span></li>`
            ).join("");
        }

        xaiHtml = `
            <div class="xai-badge-container mt-2 mb-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold fs-8 text-uppercase text-muted"><i class="bi bi-diagram-3 me-1"></i> Explainable AI Decision Tree</span>
                    <span class="badge ${alertClass} px-2 py-1">${escapeHtml(xai.prediction.toUpperCase())} (${(xai.confidence * 100).toFixed(1)}% confidence)</span>
                </div>
                <div class="small text-secondary mb-1"><strong>Root Cause:</strong> ${escapeHtml(xai.root_cause || 'Pattern identified')}</div>
                ${factorsList ? `<ul class="mb-0 ps-3 small text-muted">${factorsList}</ul>` : ''}
            </div>
        `;
    }

    let suggestionsHtml = "";
    if (payload.suggestions && payload.suggestions.length > 0) {
        suggestionsHtml = `
            <div class="mt-3 pt-2 border-top d-flex flex-wrap gap-1 align-items-center">
                <small class="text-muted me-1">Suggested:</small>
                ${payload.suggestions.map(s => `<span class="suggestion-chip" onclick="sendPrompt('${escapeQuotes(s)}')">${escapeHtml(s)}</span>`).join("")}
            </div>
        `;
    }

    let formattedContent = payload.content || "Analysis complete.";
    if (typeof marked !== "undefined" && marked.parse) {
        try {
            formattedContent = marked.parse(formattedContent);
        } catch (e) {
            formattedContent = escapeHtml(formattedContent).replace(/\n/g, "<br/>");
        }
    } else {
        formattedContent = escapeHtml(formattedContent).replace(/\n/g, "<br/>");
    }

    botDiv.innerHTML = `
        <div class="avatar-bot me-2">
            <i class="bi bi-robot"></i>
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
    div.className = "d-flex flex-row justify-content-start mb-3 message-bot";
    div.innerHTML = `
        <div class="avatar-bot bg-danger text-white me-2">
            <i class="bi bi-exclamation-triangle"></i>
        </div>
        <div class="chat-bubble-bot border-danger text-danger">
            <strong>Error</strong>
            <div class="small mt-1">${escapeHtml(msg)}</div>
        </div>
    `;
    feed.appendChild(div);
    feed.scrollTop = feed.scrollHeight;
}

function clearChat() {
    const feed = document.getElementById("chatFeed");
    feed.innerHTML = `
        <div class="d-flex flex-row justify-content-start mb-3 message-bot">
            <div class="avatar-bot me-2">
                <i class="bi bi-robot"></i>
            </div>
            <div class="chat-bubble-bot">
                <div class="fw-semibold text-dark mb-1">Chat Cleared</div>
                <div class="text-muted small">
                    You can ask a question about campaign number analysis, explainable AI diagnoses, or system event logs.
                </div>
            </div>
        </div>
    `;
}

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}

function escapeQuotes(text) {
    return String(text).replace(/\\/g, "\\\\").replace(/'/g, "\\'");
}

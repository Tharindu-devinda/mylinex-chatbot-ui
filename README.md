# Laravel Chatbot UI

This package adds a chatbot widget to successful HTML responses. The widget's
CSS, JavaScript (`marked.umd.js` and `chat.js`), and inline SVG icons are
embedded directly into the rendered widget HTML, so no CDN, no `vendor:publish`,
and no extra asset routes are required. JSON responses, unsuccessful responses,
AJAX/HTMX requests, and pages that already contain the widget are left
unchanged.

## Installation from GitHub

In the Laravel application's root `composer.json`, add the package repository:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/Tharindu-devinda/mylinex-chatbot-ui"
        }
    ]
}
```

If the application already has a `repositories` section, add this entry to its
existing list. Then install the package from the application root:

```bash
composer require mylinex/chatbot-ui:dev-main
```

This command assumes the package's branch is named `main`. If you use another
branch, replace `dev-main` with `dev-<branch-name>` (for example,
`dev-develop`). For a private repository, make sure Composer has access to it
through your GitHub credentials.

Laravel automatically discovers the package's service provider.

## Configuration

Place the Chatbot Gateway key file inside the Laravel project (for example,
`storage/keys/gateway.key`), then set the gateway URL and key path in the
Laravel application's `.env` file:

```env
CHATBOT_UI_API_BASE_URL=http://127.0.0.1:8002
# Optional port override if CHATBOT_UI_API_BASE_URL omits the port:
# CHATBOT_UI_GATEWAY_PORT=8002
# Path to the gateway key file (relative to the Laravel project root, or absolute):
CHATBOT_UI_PUBLIC_KEY_PATH=storage/keys/gateway.key
# Optional fallback if providing the key directly in .env instead of a file:
# CHATBOT_UI_API_KEY=your-secret-api-key
```

The package embeds its CSS and JavaScript directly in the rendered widget, so no
`vendor:publish` command or asset route is required.
Widget icons use SVG files from `resources/images/` (`mask-image`) and CSS, and
`marked` is bundled locally (`licenses/marked.LICENSE`), so no CDN is needed.
The widget layout uses scoped package CSS and does not require Bootstrap.

## Backend endpoints & Chatbot Gateway integration

The browser widget sends requests only to your Laravel backend, never directly to the Chatbot Gateway:

* `POST /chatbot-ui/chat` (`web`, `auth`): verifies `Auth::user()`, validates `message`, reads the gateway key from `CHATBOT_UI_PUBLIC_KEY_PATH` (or `CHATBOT_UI_API_KEY`), and forwards a `POST {baseUrl}/api/v1/chat` request with the `X-API-Key` header and JSON body:

```json
{
    "message": "User message",
    "authuser": {
        "id": 1,
        "name": "Example User"
    }
}
```

## Manual component usage

The widget is injected automatically. If you need to place it yourself, use
`<x-chatbot-ui::chatbot />`. Automatic injection detects an existing widget and
will not add a second one.

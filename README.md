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

Set the chatbot API URL in the Laravel application's `.env` file:

```env
CHATBOT_UI_API_BASE_URL=https://your-chatbot-api.example.com
```

The package embeds its CSS and JavaScript directly in the rendered widget, so no
`vendor:publish` command or asset route is required.
Widget icons are inline SVGs, and `marked` is bundled locally (`licenses/marked.LICENSE`),
so no CDN is needed.
The widget layout uses scoped package CSS and does not require Bootstrap.

## Authenticated user endpoint

The package provides `GET /chatbot-ui/user` for the currently authenticated
Laravel user. The route uses the application's `web` and `auth` middleware, so
the request must use the same session and default authentication guard as the
Laravel app.

The response contains the authenticated user's ID and name under the
`authuser` key:

```json
{
    "authuser": {
        "id": 1,
        "name": "Example User"
    }
}
```

The chatbot widget calls this endpoint to display the authenticated user's
name; it does not return the full user model.

## Manual component usage

The widget is injected automatically. If you need to place it yourself, use
`<x-chatbot-ui::chatbot />`. Automatic injection detects an existing widget and
will not add a second one.

# Laravel Chatbot UI

This package adds a chatbot widget to successful HTML responses. The widget's
CSS, JavaScript (`marked.umd.js` and `chat.js`), and inline SVG icons are
embedded directly into the rendered widget HTML, so no CDN, `vendor:publish`,
or extra asset routes are required. JSON responses, unsuccessful responses,
AJAX/HTMX requests, and pages that already contain the widget are left
unchanged.

## Installation

Configure the package source in the Laravel application's Composer
configuration according to your deployment. Then install the package from the
application root:

```bash
composer require mylinex/chatbot-ui:dev-main
```

Change the version constraint if you install a different package branch or
release. Laravel automatically discovers the package's service provider.

## Configuration

Set these environment variables in the Laravel application or deployment
configuration. Do not commit deployment-specific values or private keys:

| Variable | Purpose | Default |
| --- | --- | --- |
| `CHATBOT_UI_API_BASE_URL` | Chatbot Gateway base address | None |
| `CHATBOT_UI_PRIVATE_KEY_PATH` | Path to the RSA private signing key, relative to the Laravel project root or absolute | None |
| `CHATBOT_UI_TIMEOUT` | Gateway request timeout in seconds | `30` |
| `CHATBOT_UI_JWT_TTL_SECONDS` | JWT lifetime in seconds | `300` |

Keep the RSA private key on the Laravel server and configure the corresponding
public key on the Gateway. The widget's styles and scripts are embedded in the
rendered HTML; no asset publishing step is required.

## Chat integration

The browser sends chat messages to the package's authenticated Laravel route.
The controller validates the message, then the Gateway client signs a
short-lived RS256 JWT and forwards the message together with the authenticated
Laravel user model as the `authuser` JSON object. The JWT subject identifies
the user's authentication identifier.

The user model is serialized according to Laravel's JSON serialization rules.
Only send attributes the Gateway is authorized to receive; configure hidden
attributes on the user model to exclude secrets. The JWT signature does not
encrypt the request body. Use HTTPS for communication with the Gateway.

The Gateway must verify the JWT using the matching public key. Keep private
keys and deployment-specific Gateway addresses in secure configuration, not
in this public repository.

## Manual component usage

The widget is injected automatically. If you need to place it yourself, use
`<x-chatbot-ui::chatbot />`. Automatic injection detects an existing widget and
will not add a second one.

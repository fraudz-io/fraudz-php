# fraudz-php

[![Packagist](https://img.shields.io/packagist/v/fraudz/fraudz-php)](https://packagist.org/packages/fraudz/fraudz-php)
[![PHP](https://img.shields.io/packagist/dependency-v/fraudz/fraudz-php/php)](https://packagist.org/packages/fraudz/fraudz-php)
[![CI](https://github.com/fraudz-io/fraudz-php/actions/workflows/ci.yml/badge.svg)](https://github.com/fraudz-io/fraudz-php/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue)](https://github.com/fraudz-io/fraudz-php/blob/main/LICENSE)

The official PHP client for [Fraudz](https://fraudz.io), which detects **AI bots, fake leads and click fraud**.
Score leads, IPs and visits from your server from 0 to 100 with a reason for every point, report which leads
were real, and verify Fraudz webhooks.

Typical uses: screening sign-up and contact forms, keeping fake leads out of your CRM, sending only real leads
to Google, Microsoft and Meta Ads, and spotting bot and AI-agent traffic.

```bash
composer require fraudz/fraudz-php
```

PHP 8.1+. No dependencies beyond the `curl` and `json` extensions. Works with Laravel, Symfony, WordPress or plain PHP.

## Quick start

Find your site's **secret API key** (`fz_sk_...`) under **Settings** in the [Fraudz dashboard](https://fraudz.io/app/),
and keep it on your server only.

```php
use Fraudz\Fraudz;

$fraudz = new Fraudz();   // reads FRAUDZ_SECRET_KEY from the environment

$result = $fraudz->checkLead(
    email: $_POST['email'],
    phone: $_POST['phone'] ?? null,
    sessionId: $_POST['fraudz_session'] ?? null,   // from Fraudz.sessionId() in the browser, if you use the tag
    ip: $_SERVER['REMOTE_ADDR'],                    // without a session, pass the visitor's IP and user agent
    userAgent: $_SERVER['HTTP_USER_AGENT'] ?? null,
    externalId: 'signup-' . $formId,                // makes the call safe to repeat
);

echo $result->score, ' ', $result->decision;      // 0-100, allow | monitor | review | block
foreach ($result->reasons as $reason) {
    echo "+{$reason->points} {$reason->label}\n";
}

if ($result->isBlocked()) {
    // reject
} elseif ($result->needsReview()) {
    // hold for review: $result->leadId
} else {
    // accept
}
```

### `decision` and `action`

- **`decision`** is Fraudz's verdict from the score and your thresholds: `allow`, `monitor`, `review` or `block`.
- **`action`** is what your code should do, and depends on the site's mode. In **Monitor** mode (the default for
  new sites) it is always `allow`, so nothing is blocked while you check the results. In **Enforce** mode
  (plans from 100K visits) it follows the decision.

`isBlocked()`, `needsReview()` and `isAllowed()` read `action`, so switching a site to Enforce in the dashboard
starts blocking without a code change.

## All methods

| Method | What it does |
|---|---|
| `checkLead(email:, phone:, sessionId:, ip:, userAgent:, externalId:, value:)` | Score a lead (form submission). Needs `email` or `phone`. |
| `checkIp(string $ip)` | Score an IP: hosting, Tor, VPN, country, network and your rules. `$result->ip` has the details. |
| `checkSession(string $sessionId)` | The score of a visit recorded by the browser tag. |
| `trackEvent(string $type, ?string $sessionId, array $properties)` | Record a custom event such as `"signup"` or `"purchase"`. |
| `reportOutcome(string $leadId, 'genuine'\|'fraud')` | Tell Fraudz how a lead turned out. Genuine leads feed Google, Microsoft and Meta Ads conversions. |
| `getVisitor(string $visitorId)` | A browser's sessions, IPs, devices and recent scores on your site. |

Every result keeps the full JSON response in `$result->raw`.

## Errors

All exceptions extend `Fraudz\Exception\FraudzException`.

| Exception | When |
|---|---|
| `AuthenticationException` | 401: missing or wrong secret key |
| `PlanLimitException` | 402: the plan's monthly visits are used up |
| `NotFoundException` | 404: unknown lead, session or visitor |
| `ValidationException` | 422: invalid input |
| `RateLimitException` | 429: too many requests |
| `ApiException` | any other error status (`getStatusCode()`, `getMessage()`, `getBody()`) |
| `ApiConnectionException` | Fraudz couldn't be reached (network error or timeout) |

Network errors and 502/503/504 responses are retried (2 retries by default, `maxRetries:`). Errors returned by the
API itself are never retried, so a lead is never scored twice by accident.

**Fail open on your sign-up form.** A fraud check shouldn't stop real customers if the network has a problem:

```php
try {
    $result = $fraudz->checkLead(email: $email, ip: $ip);
} catch (\Fraudz\Exception\ApiConnectionException) {
    $result = null;   // accept the lead, and check it later
}
```

## Webhooks

Fraudz sends `lead.scored` and `session.high_risk` events, signed with your site's webhook secret (`whsec_...`).
Verify them against the **raw** request body:

```php
use Fraudz\Webhook;
use Fraudz\Exception\SignatureVerificationException;

try {
    $event = Webhook::verify(
        file_get_contents('php://input'),
        $_SERVER['HTTP_FRAUDZ_SIGNATURE'] ?? null,
        getenv('FRAUDZ_WEBHOOK_SECRET'),
    );
} catch (SignatureVerificationException) {
    http_response_code(400);
    exit;
}

if ($event->type === 'lead.scored' && $event->data['score'] >= 80) {
    flagLead($event->data['lead_id']);
}
http_response_code(200);
```

Events older than 5 minutes are rejected (`tolerance:` to change), which stops replayed requests.

## Configuration

```php
$fraudz = new Fraudz(
    secretKey: 'fz_sk_...',          // default: FRAUDZ_SECRET_KEY
    baseUrl: 'https://fraudz.io',     // default (or FRAUDZ_BASE_URL)
    timeout: 5.0,                     // seconds per request
    maxRetries: 2,
    transport: $myTransport,          // optional: your own Fraudz\Http\Transport (framework HTTP client, proxy, tests)
);
```

Examples for Laravel and plain-PHP webhooks are in [`examples/`](examples).

## Links

- API reference: https://fraudz.io/docs/server-api/
- Other languages: [Python](https://github.com/fraudz-io/fraudz-python)
- Support: hello@fraudz.io · Security reports: security@fraudz.io

## Development

```bash
composer install
composer test       # PHPUnit
composer analyse    # PHPStan, level max
```

MIT licensed. Made by [Fraudz](https://fraudz.io).

<?php

// Plain PHP: receive and verify Fraudz webhooks (point your site's webhook URL at this file).

require __DIR__ . '/../vendor/autoload.php';

use Fraudz\Exception\SignatureVerificationException;
use Fraudz\Webhook;

try {
    $event = Webhook::verify(
        (string) file_get_contents('php://input'),          // the raw body, exactly as sent
        $_SERVER['HTTP_FRAUDZ_SIGNATURE'] ?? null,
        (string) getenv('FRAUDZ_WEBHOOK_SECRET'),            // whsec_..., under Settings → Webhook
    );
} catch (SignatureVerificationException) {
    http_response_code(400);
    exit;
}

if ($event->type === 'session.high_risk') {
    error_log("high-risk visit {$event->data['session_id']} scored {$event->data['score']}");
}
http_response_code(200);

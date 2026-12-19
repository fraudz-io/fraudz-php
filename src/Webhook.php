<?php

declare(strict_types=1);

namespace Fraudz;

use Fraudz\Exception\SignatureVerificationException;

/**
 * Verify Fraudz webhooks.
 *
 * Fraudz signs every webhook with your site's webhook secret (whsec_..., under Settings → Webhook):
 *
 *     Fraudz-Signature: t=<unix time>,v1=<hex HMAC-SHA256 of "<t>.<raw body>">
 *
 * Always verify the raw request body (e.g. file_get_contents('php://input')), before decoding it.
 */
final class Webhook
{
    public const DEFAULT_TOLERANCE = 300;

    /**
     * Check a webhook's signature and age, and return the parsed event.
     *
     * @throws SignatureVerificationException if the header is missing or malformed, the signature doesn't match,
     *     or the timestamp is more than $tolerance seconds from now (replay protection)
     */
    public static function verify(string $payload, ?string $signatureHeader, string $secret,
                                  int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): WebhookEvent
    {
        if ($secret === '') {
            throw new SignatureVerificationException('No webhook secret given');
        }
        if ($signatureHeader === null || $signatureHeader === '') {
            throw new SignatureVerificationException('Missing Fraudz-Signature header');
        }
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }
        if ($timestamp === null) {
            throw new SignatureVerificationException('Malformed Fraudz-Signature header');
        }
        if ($signatures === []) {
            throw new SignatureVerificationException('No v1 signature in Fraudz-Signature header');
        }
        if (abs(($now ?? time()) - $timestamp) > $tolerance) {
            throw new SignatureVerificationException('Webhook timestamp is outside the allowed tolerance');
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        $valid = false;
        foreach ($signatures as $signature) {
            $valid = hash_equals($expected, $signature) || $valid;
        }
        if (!$valid) {
            throw new SignatureVerificationException("Webhook signature doesn't match");
        }
        $event = json_decode($payload, true);
        if (!is_array($event)) {
            throw new SignatureVerificationException("Webhook body isn't valid JSON");
        }
        $data = $event['data'] ?? [];
        /** @var array<string, mixed> $data */
        $data = is_array($data) ? $data : [];
        /** @var array<string, mixed> $event */
        return new WebhookEvent(
            is_scalar($event['id'] ?? null) ? (string) $event['id'] : '',
            is_scalar($event['type'] ?? null) ? (string) $event['type'] : '',
            is_numeric($event['created'] ?? null) ? (int) $event['created'] : 0,
            $data,
            $event,
        );
    }
}

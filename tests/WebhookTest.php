<?php

declare(strict_types=1);

namespace Fraudz\Tests;

use Fraudz\Exception\SignatureVerificationException;
use Fraudz\Webhook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test';
    private const BODY = '{"id":"evt_1","type":"lead.scored","created":1000,"data":{"lead_id":"ld_1","score":90}}';

    private static function header(int $ts, string $body = self::BODY, string $secret = self::SECRET): string
    {
        return 't=' . $ts . ',v1=' . hash_hmac('sha256', $ts . '.' . $body, $secret);
    }

    public function testValidWebhook(): void
    {
        $e = Webhook::verify(self::BODY, self::header(1000), self::SECRET, now: 1010);
        self::assertSame('lead.scored', $e->type);
        self::assertSame(90, $e->data['score']);
        self::assertSame('evt_1', $e->id);
    }

    /** @return iterable<array{?string, int, string, string}> */
    public static function invalid(): iterable
    {
        yield 'missing header' => [null, 1010, self::SECRET, self::BODY];
        yield 'malformed' => ['garbage', 1010, self::SECRET, self::BODY];
        yield 'no signature' => ['t=1000', 1010, self::SECRET, self::BODY];
        yield 'too old (replay)' => ['HEADER', 2000, self::SECRET, self::BODY];
        yield 'wrong secret' => ['HEADER', 1010, 'whsec_other', self::BODY];
        yield 'body changed' => ['HEADER', 1010, self::SECRET, self::BODY . ' '];
    }

    #[DataProvider('invalid')]
    public function testInvalidWebhooks(?string $sig, int $now, string $secret, string $body): void
    {
        if ($sig === 'HEADER') {
            $sig = self::header(1000);
        }
        $this->expectException(SignatureVerificationException::class);
        Webhook::verify($body, $sig, $secret, now: $now);
    }

    /** The same signing as the Fraudz backend (and the Python client): HMAC-SHA256 of "<t>.<raw body>". */
    public function testMatchesTheServerSigning(): void
    {
        $ts = 1_700_000_000;
        $mac = hash_hmac('sha256', $ts . '.' . self::BODY, self::SECRET);
        self::assertSame('lead.scored', Webhook::verify(self::BODY, "t=$ts,v1=$mac", self::SECRET, now: $ts)->type);
    }
}

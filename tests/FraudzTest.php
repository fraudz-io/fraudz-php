<?php

declare(strict_types=1);

namespace Fraudz\Tests;

use Fraudz\Exception;
use Fraudz\Fraudz;
use Fraudz\Http\Response;
use Fraudz\Http\TransportException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FraudzTest extends TestCase
{
    private const KEY = 'fz_sk_test_1234567890';

    /** @return array<string, mixed> */
    private static function lead(array $extra = []): array
    {
        return array_merge([
            'lead_id' => 'ld_1', 'external_id' => 'order-7', 'session_id' => 's_1', 'email' => 'x@mailinator.com',
            'phone' => null, 'score' => 85, 'decision' => 'block', 'action' => 'block', 'mode' => 'enforce',
            'reasons' => [
                ['code' => 'disposable_email', 'points' => 45, 'label' => 'Disposable email'],
                ['code' => 'fast_submit', 'points' => 30, 'label' => 'Form filled too fast'],
            ],
            'ip' => '3.5.140.50', 'country' => 'US', 'source' => 'api', 'created_at' => '2026-12-18T10:00:00Z',
        ], $extra);
    }

    private static function client(FakeTransport $t, int $retries = 2): Fraudz
    {
        return new Fraudz(self::KEY, 'https://api.test/', maxRetries: $retries, transport: $t, sleep: static function (float $s): void {
        });
    }

    public function testCheckLeadSendsAuthAndBodyAndParsesResult(): void
    {
        $t = new FakeTransport(fn () => FakeTransport::json(200, self::lead()));
        $r = self::client($t)->checkLead(email: 'x@mailinator.com', sessionId: 's_1', externalId: 'order-7');
        $req = $t->requests[0];
        self::assertSame('POST', $req['method']);
        self::assertSame('https://api.test/api/v1/check/lead', $req['url']);
        self::assertSame('Bearer ' . self::KEY, $req['headers']['Authorization']);
        self::assertStringStartsWith('fraudz-php/', $req['headers']['User-Agent']);
        self::assertSame(['email' => 'x@mailinator.com', 'session_id' => 's_1', 'external_id' => 'order-7'], json_decode((string) $req['body'], true));
        self::assertSame(85, $r->score);
        self::assertTrue($r->isBlocked());
        self::assertFalse($r->isAllowed());
        self::assertSame(['disposable_email', 'fast_submit'], array_map(fn ($x) => $x->code, $r->reasons));
        self::assertSame(45, $r->reasons[0]->points);
        self::assertSame('api', $r->raw['source']);
        self::assertSame('ld_1', $r->leadId);
    }

    public function testCheckLeadNeedsEmailOrPhone(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        self::client(new FakeTransport(fn () => FakeTransport::json(200, self::lead())))->checkLead(ip: '1.2.3.4');
    }

    /** @return iterable<array{int, class-string}> */
    public static function statuses(): iterable
    {
        yield [401, Exception\AuthenticationException::class];
        yield [402, Exception\PlanLimitException::class];
        yield [404, Exception\NotFoundException::class];
        yield [422, Exception\ValidationException::class];
        yield [429, Exception\RateLimitException::class];
        yield [500, Exception\ApiException::class];
    }

    /** @param class-string $class */
    #[DataProvider('statuses')]
    public function testErrorsMapToExceptions(int $status, string $class): void
    {
        $c = self::client(new FakeTransport(fn () => FakeTransport::json($status, ['detail' => 'nope'])), 0);
        try {
            $c->checkIp('1.2.3.4');
            self::fail('no exception');
        } catch (Exception\ApiException $e) {
            self::assertInstanceOf($class, $e);
            self::assertSame($status, $e->getStatusCode());
            self::assertSame('nope', $e->getMessage());
        }
    }

    public function testValidationDetailListIsReadable(): void
    {
        $detail = [['loc' => ['body', 'ip'], 'msg' => 'String should have at most 45 characters']];
        $c = self::client(new FakeTransport(fn () => FakeTransport::json(422, ['detail' => $detail])));
        $this->expectException(Exception\ValidationException::class);
        $this->expectExceptionMessage('at most 45');
        $c->checkIp(str_repeat('x', 50));
    }

    public function testRetriesGatewayErrorsButNotApiErrors(): void
    {
        $n = 0;
        $ok = ['score' => 0, 'decision' => 'allow', 'action' => 'allow', 'reasons' => [], 'ip' => ['ip' => '1.1.1.1'], 'mode' => 'monitor'];
        $t = new FakeTransport(function () use (&$n, $ok) {
            $n++;
            return $n < 3 ? new Response(503, '') : FakeTransport::json(200, $ok);
        });
        self::assertTrue(self::client($t)->checkIp('1.1.1.1')->isAllowed());
        self::assertSame(3, $n);

        $n = 0;
        $t = new FakeTransport(function () use (&$n) {
            $n++;
            return FakeTransport::json(500, ['detail' => 'boom']);
        });
        try {
            self::client($t)->checkIp('1.1.1.1');
        } catch (Exception\ApiException) {
        }
        self::assertSame(1, $n, 'a 500 from the API is never retried (it could score twice)');
    }

    public function testNetworkErrorRaisesConnectionException(): void
    {
        $t = new FakeTransport(fn () => throw new TransportException('refused'));
        $this->expectException(Exception\ApiConnectionException::class);
        self::client($t)->checkSession('s_1');
    }

    public function testKeyRequiredAndNeverDumped(): void
    {
        putenv('FRAUDZ_SECRET_KEY');
        try {
            new Fraudz();
            self::fail('no exception');
        } catch (Exception\AuthenticationException) {
        }
        try {
            new Fraudz('pk_wrong');
            self::fail('no exception');
        } catch (Exception\AuthenticationException) {
        }
        putenv('FRAUDZ_SECRET_KEY=' . self::KEY);
        $c = new Fraudz();
        putenv('FRAUDZ_SECRET_KEY');
        self::assertStringNotContainsString(self::KEY, print_r($c, true));
        self::assertStringNotContainsString(self::KEY, var_export($c->__debugInfo(), true));
    }

    public function testOutcomeVisitorEventAndIp(): void
    {
        $t = new FakeTransport(function (string $method, string $url, ?string $body) {
            $path = (string) parse_url($url, PHP_URL_PATH);
            if (str_ends_with($path, '/outcome')) {
                self::assertSame(['outcome' => 'genuine'], json_decode((string) $body, true));
                self::assertStringContainsString('ld%2F1', $url);
                return FakeTransport::json(200, self::lead(['outcome' => 'genuine']));
            }
            if (str_starts_with($path, '/api/v1/visitors/')) {
                self::assertSame('GET', $method);
                return FakeTransport::json(200, ['visitor_id' => 'v_1', 'sessions' => 3, 'ips' => ['1.1.1.1'], 'devices' => [],
                    'last_score' => 20, 'recent_sessions' => [['session_id' => 's_1', 'score' => 20, 'decision' => 'monitor', 'ip' => '1.1.1.1']]]);
            }
            if ($path === '/api/v1/events') {
                self::assertSame('{"type":"signup","properties":{"plan":"pro"},"session_id":"s_1"}', $body);
                return FakeTransport::json(202, ['ok' => true]);
            }
            if ($path === '/api/v1/check/ip') {
                return FakeTransport::json(200, ['score' => 35, 'decision' => 'monitor', 'action' => 'allow', 'mode' => 'monitor',
                    'reasons' => [['code' => 'hosting_ip', 'points' => 35, 'label' => 'Hosting']],
                    'ip' => ['ip' => '3.5.140.50', 'country' => 'US', 'asn' => 16509, 'asn_org' => 'AMAZON',
                        'network_type' => 'hosting', 'is_tor' => false, 'is_hosting' => true, 'is_vpn' => null]]);
            }
            return FakeTransport::json(404, ['detail' => 'not found']);
        });
        $c = self::client($t);
        try {
            $c->reportOutcome('ld_1', 'maybe');
            self::fail('no exception');
        } catch (\InvalidArgumentException) {
        }
        self::assertSame('genuine', $c->reportOutcome('ld/1', 'genuine')->outcome);
        $v = $c->getVisitor('v_1');
        self::assertSame(3, $v->sessions);
        self::assertSame(20, $v->recentSessions[0]['score']);
        $c->trackEvent('signup', 's_1', ['plan' => 'pro']);
        $ip = $c->checkIp('3.5.140.50');
        self::assertTrue($ip->ip->isHosting);
        self::assertSame(16509, $ip->ip->asn);
        self::assertNull($ip->ip->isVpn);
        self::assertTrue($ip->isAllowed());
    }

    public function testEmptyPropertiesAreSentAsObject(): void
    {
        $t = new FakeTransport(fn () => FakeTransport::json(202, ['ok' => true]));
        self::client($t)->trackEvent('signup');
        self::assertSame('{"type":"signup","properties":{}}', $t->requests[0]['body']);
    }
}

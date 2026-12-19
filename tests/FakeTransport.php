<?php

declare(strict_types=1);

namespace Fraudz\Tests;

use Fraudz\Http\Response;
use Fraudz\Http\Transport;

/** Records requests and answers with a callback. */
final class FakeTransport implements Transport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];

    /** @param \Closure(string, string, ?string): Response $handler */
    public function __construct(private readonly \Closure $handler)
    {
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): Response
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];
        return ($this->handler)($method, $url, $body);
    }

    /** @param array<string, mixed> $json */
    public static function json(int $status, array $json): Response
    {
        return new Response($status, (string) json_encode($json));
    }
}

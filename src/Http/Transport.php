<?php

declare(strict_types=1);

namespace Fraudz\Http;

/**
 * Sends HTTP requests. The default is CurlTransport; provide your own to use your framework's HTTP client,
 * a proxy, or a fake in tests. Throw TransportException when the request couldn't be sent or completed.
 */
interface Transport
{
    /** @param array<string, string> $headers */
    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): Response;
}

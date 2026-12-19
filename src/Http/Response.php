<?php

declare(strict_types=1);

namespace Fraudz\Http;

/** A raw HTTP response from a Transport. */
final class Response
{
    public function __construct(public readonly int $status, public readonly string $body)
    {
    }
}

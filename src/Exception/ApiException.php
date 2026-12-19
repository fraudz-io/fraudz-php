<?php

declare(strict_types=1);

namespace Fraudz\Exception;

/** The API answered with an error status. */
class ApiException extends FraudzException
{
    /** @param mixed $body the decoded JSON error body, or the raw text */
    public function __construct(string $message, private readonly int $statusCode, private readonly mixed $body = null)
    {
        parent::__construct($message, $statusCode);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getBody(): mixed
    {
        return $this->body;
    }

    /** The exception class for an HTTP status. */
    public static function forStatus(int $status, string $message, mixed $body): self
    {
        return match ($status) {
            401 => new AuthenticationException($message, $status, $body),
            402 => new PlanLimitException($message, $status, $body),
            404 => new NotFoundException($message, $status, $body),
            422 => new ValidationException($message, $status, $body),
            429 => new RateLimitException($message, $status, $body),
            default => new self($message, $status, $body),
        };
    }
}

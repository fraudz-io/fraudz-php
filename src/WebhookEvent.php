<?php

declare(strict_types=1);

namespace Fraudz;

/** A verified webhook: `type` is "lead.scored" or "session.high_risk"; `data` is the lead or session. */
final class WebhookEvent
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly int $created,
        public readonly array $data,
        public readonly array $raw,
    ) {
    }
}

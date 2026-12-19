<?php

declare(strict_types=1);

namespace Fraudz\Result;

/**
 * Score, decision, action and reasons, shared by every result.
 *
 * `decision` is Fraudz's verdict (allow, monitor, review, block). `action` is what to do now: in Monitor mode
 * (the default) it is always "allow"; in Enforce mode it follows the decision. The helpers read `action`.
 */
abstract class Verdict
{
    /**
     * @param list<Reason> $reasons
     * @param array<string, mixed> $raw the full JSON response
     */
    public function __construct(
        public readonly int $score,
        public readonly string $decision,
        public readonly string $action,
        public readonly array $reasons,
        public readonly array $raw,
    ) {
    }

    /** True when Fraudz says to block (only in Enforce mode; Monitor mode always allows). */
    public function isBlocked(): bool
    {
        return $this->action === 'block';
    }

    /** True when Fraudz says to hold for review or a challenge. */
    public function needsReview(): bool
    {
        return $this->action === 'review';
    }

    public function isAllowed(): bool
    {
        return $this->action === 'allow';
    }
}

<?php

declare(strict_types=1);

namespace Fraudz\Result;

/** The result of checkSession(): the visit scored by the browser tag. */
final class SessionResult extends Verdict
{
    public readonly string $sessionId;
    public readonly string $mode;
    public readonly ?string $visitorId;
    public readonly ?string $ip;
    public readonly ?string $country;
    public readonly ?string $networkType;
    public readonly ?string $source;
    public readonly ?string $landingUrl;
    public readonly ?string $startedAt;

    /** @param array<string, mixed> $d */
    public function __construct(array $d)
    {
        parent::__construct(Value::int($d, 'score'), Value::str($d, 'decision'), Value::str($d, 'action'),
            Reason::list($d['reasons'] ?? []), $d);
        $this->sessionId = Value::str($d, 'session_id');
        $this->mode = Value::str($d, 'mode');
        $this->visitorId = Value::strOrNull($d, 'visitor_id');
        $this->ip = Value::strOrNull($d, 'ip');
        $this->country = Value::strOrNull($d, 'country');
        $this->networkType = Value::strOrNull($d, 'network_type');
        $this->source = Value::strOrNull($d, 'source');
        $this->landingUrl = Value::strOrNull($d, 'landing_url');
        $this->startedAt = Value::strOrNull($d, 'started_at');
    }
}

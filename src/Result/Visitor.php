<?php

declare(strict_types=1);

namespace Fraudz\Result;

/** A browser's history on your site: sessions, IPs, devices and recent scores. */
final class Visitor
{
    public readonly string $visitorId;
    public readonly int $sessions;
    /** @var list<string> */
    public readonly array $ips;
    /** @var list<mixed> */
    public readonly array $devices;
    public readonly ?string $firstSeenAt;
    public readonly ?string $lastSeenAt;
    public readonly ?int $lastScore;
    /** @var list<array{session_id: string, score: int, decision: string, ip: ?string, started_at: ?string}> */
    public readonly array $recentSessions;

    /** @param array<string, mixed> $raw */
    public function __construct(public readonly array $raw)
    {
        $this->visitorId = Value::str($raw, 'visitor_id');
        $this->sessions = Value::int($raw, 'sessions');
        $this->ips = array_values(array_map('strval', array_filter((array) ($raw['ips'] ?? []), 'is_scalar')));
        $this->devices = array_values((array) ($raw['devices'] ?? []));
        $this->firstSeenAt = Value::strOrNull($raw, 'first_seen_at');
        $this->lastSeenAt = Value::strOrNull($raw, 'last_seen_at');
        $this->lastScore = Value::intOrNull($raw, 'last_score');
        $recent = [];
        foreach ((array) ($raw['recent_sessions'] ?? []) as $s) {
            if (is_array($s)) {
                /** @var array<string, mixed> $s */
                $recent[] = [
                    'session_id' => Value::str($s, 'session_id'),
                    'score' => Value::int($s, 'score'),
                    'decision' => Value::str($s, 'decision'),
                    'ip' => Value::strOrNull($s, 'ip'),
                    'started_at' => Value::strOrNull($s, 'started_at'),
                ];
            }
        }
        $this->recentSessions = $recent;
    }
}

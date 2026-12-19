<?php

declare(strict_types=1);

namespace Fraudz\Result;

/** The result of checkIp(). */
final class IpCheckResult extends Verdict
{
    public readonly string $mode;
    public readonly IpInfo $ip;

    /** @param array<string, mixed> $d */
    public function __construct(array $d)
    {
        parent::__construct(Value::int($d, 'score'), Value::str($d, 'decision'), Value::str($d, 'action'),
            Reason::list($d['reasons'] ?? []), $d);
        $this->mode = Value::str($d, 'mode');
        $this->ip = new IpInfo(Value::map($d, 'ip'));
    }
}

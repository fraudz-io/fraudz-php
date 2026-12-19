<?php

declare(strict_types=1);

namespace Fraudz\Result;

/** The result of checkLead() or reportOutcome(). */
final class LeadResult extends Verdict
{
    public readonly string $leadId;
    public readonly string $mode;
    public readonly ?string $externalId;
    public readonly ?string $sessionId;
    public readonly ?string $email;
    public readonly ?string $phone;
    public readonly ?string $ip;
    public readonly ?string $country;
    public readonly ?string $gclid;
    public readonly ?string $msclkid;
    public readonly ?string $fbclid;
    public readonly ?string $source;
    public readonly ?string $createdAt;
    public readonly ?string $outcome;

    /** @param array<string, mixed> $d */
    public function __construct(array $d)
    {
        parent::__construct(Value::int($d, 'score'), Value::str($d, 'decision'), Value::str($d, 'action'),
            Reason::list($d['reasons'] ?? []), $d);
        $this->leadId = Value::str($d, 'lead_id');
        $this->mode = Value::str($d, 'mode');
        $this->externalId = Value::strOrNull($d, 'external_id');
        $this->sessionId = Value::strOrNull($d, 'session_id');
        $this->email = Value::strOrNull($d, 'email');
        $this->phone = Value::strOrNull($d, 'phone');
        $this->ip = Value::strOrNull($d, 'ip');
        $this->country = Value::strOrNull($d, 'country');
        $this->gclid = Value::strOrNull($d, 'gclid');
        $this->msclkid = Value::strOrNull($d, 'msclkid');
        $this->fbclid = Value::strOrNull($d, 'fbclid');
        $this->source = Value::strOrNull($d, 'source');
        $this->createdAt = Value::strOrNull($d, 'created_at');
        $this->outcome = Value::strOrNull($d, 'outcome');
    }
}

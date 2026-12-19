<?php

declare(strict_types=1);

namespace Fraudz\Result;

/** What Fraudz knows about an IP address. */
final class IpInfo
{
    public readonly ?string $ip;
    public readonly ?string $country;
    public readonly ?int $asn;
    public readonly ?string $asnOrg;
    /** residential, hosting, tor, private or unknown */
    public readonly ?string $networkType;
    public readonly bool $isTor;
    public readonly bool $isHosting;
    /** null when no VPN/proxy data was available */
    public readonly ?bool $isVpn;
    public readonly ?string $vpnProvider;

    /** @param array<string, mixed> $raw */
    public function __construct(public readonly array $raw)
    {
        $this->ip = Value::strOrNull($raw, 'ip');
        $this->country = Value::strOrNull($raw, 'country');
        $this->asn = Value::intOrNull($raw, 'asn');
        $this->asnOrg = Value::strOrNull($raw, 'asn_org');
        $this->networkType = Value::strOrNull($raw, 'network_type');
        $this->isTor = (bool) ($raw['is_tor'] ?? false);
        $this->isHosting = (bool) ($raw['is_hosting'] ?? false);
        $this->isVpn = isset($raw['is_vpn']) ? (bool) $raw['is_vpn'] : null;
        $this->vpnProvider = Value::strOrNull($raw, 'vpn_provider');
    }
}

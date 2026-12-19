<?php

declare(strict_types=1);

namespace Fraudz;

use Fraudz\Exception\ApiConnectionException;
use Fraudz\Exception\ApiException;
use Fraudz\Exception\AuthenticationException;
use Fraudz\Exception\FraudzException;
use Fraudz\Http\CurlTransport;
use Fraudz\Http\Response;
use Fraudz\Http\Transport;
use Fraudz\Http\TransportException;
use Fraudz\Result\IpCheckResult;
use Fraudz\Result\LeadResult;
use Fraudz\Result\SessionResult;
use Fraudz\Result\Visitor;

/**
 * Client for the Fraudz server API (https://fraudz.io/docs/#server-api).
 *
 *     $fraudz = new \Fraudz\Fraudz();                 // reads FRAUDZ_SECRET_KEY
 *     $result = $fraudz->checkLead(email: 'jane@acme.com', sessionId: $sid);
 *     if ($result->isBlocked()) { ... }
 */
final class Fraudz
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://fraudz.io';
    /** Retried statuses: the request didn't reach Fraudz's application, so retrying can't score a lead twice. */
    private const RETRY_STATUSES = [502, 503, 504];

    private readonly string $secretKey;
    private readonly string $baseUrl;
    private readonly float $timeout;
    private readonly int $maxRetries;
    private readonly Transport $transport;
    /** @var \Closure(float): void */
    private readonly \Closure $sleep;

    /**
     * @param string|null $secretKey the site's secret API key (fz_sk_...); defaults to the FRAUDZ_SECRET_KEY environment variable
     * @param string|null $baseUrl defaults to https://fraudz.io (or FRAUDZ_BASE_URL)
     * @param float $timeout seconds per request; the default (5 s) keeps a slow network from holding up your form
     * @param int $maxRetries retries for network errors and 502/503/504 only, never for answers from the API
     * @param Transport|null $transport your own HTTP transport (framework client, proxy, tests)
     * @param (\Closure(float): void)|null $sleep how to wait between retries (tests pass a no-op)
     */
    public function __construct(
        ?string $secretKey = null,
        ?string $baseUrl = null,
        float $timeout = 5.0,
        int $maxRetries = 2,
        ?Transport $transport = null,
        ?\Closure $sleep = null,
    ) {
        $key = $secretKey ?? (getenv('FRAUDZ_SECRET_KEY') ?: null);
        if ($key === null || $key === '') {
            throw new AuthenticationException(
                'No secret API key: pass $secretKey or set FRAUDZ_SECRET_KEY. Find it under your site\'s Settings in the Fraudz dashboard.',
                401,
            );
        }
        if (!str_starts_with($key, 'fz_sk_')) {
            throw new AuthenticationException('The secret API key starts with fz_sk_. Check you copied the secret key.', 401);
        }
        $this->secretKey = $key;
        $this->baseUrl = rtrim($baseUrl ?? (getenv('FRAUDZ_BASE_URL') ?: self::DEFAULT_BASE_URL), '/');
        $this->timeout = $timeout;
        $this->maxRetries = max(0, $maxRetries);
        $this->transport = $transport ?? new CurlTransport();
        $this->sleep = $sleep ?? static function (float $seconds): void {
            usleep((int) ($seconds * 1_000_000));
        };
    }

    /** Never shows the secret key in var_dump/print_r. */
    public function __debugInfo(): array
    {
        return ['baseUrl' => $this->baseUrl, 'secretKey' => substr($this->secretKey, 0, 10) . '…'];
    }

    /**
     * Score a lead (form submission) from your server.
     *
     * Pass $sessionId (from Fraudz.sessionId() in the browser) to combine the visit's behaviour with the lead's
     * details. Without it, pass the visitor's $ip and $userAgent. $externalId makes the call idempotent:
     * repeating it returns the stored result instead of scoring again.
     */
    public function checkLead(
        ?string $email = null,
        ?string $phone = null,
        ?string $sessionId = null,
        ?string $ip = null,
        ?string $userAgent = null,
        ?string $externalId = null,
        ?float $value = null,
    ): LeadResult {
        if (($email === null || $email === '') && ($phone === null || $phone === '')) {
            throw new \InvalidArgumentException('checkLead needs an email or a phone number');
        }
        $body = array_filter([
            'email' => $email,
            'phone' => $phone,
            'session_id' => $sessionId,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'external_id' => $externalId,
            'value' => $value,
        ], static fn ($v) => $v !== null);

        return new LeadResult($this->request('POST', '/check/lead', $body));
    }

    /** Score an IP address: network type, Tor, hosting, VPN and your site's rules. */
    public function checkIp(string $ip): IpCheckResult
    {
        return new IpCheckResult($this->request('POST', '/check/ip', ['ip' => $ip]));
    }

    /** Get the score of a visit recorded by the browser tag. */
    public function checkSession(string $sessionId): SessionResult
    {
        return new SessionResult($this->request('POST', '/check/session', ['session_id' => $sessionId]));
    }

    /**
     * Record a custom event (e.g. "signup", "purchase") against a visit. Email and phone are never stored.
     *
     * @param array<string, mixed> $properties
     */
    public function trackEvent(string $type, ?string $sessionId = null, array $properties = []): void
    {
        $body = ['type' => $type, 'properties' => (object) $properties];
        if ($sessionId !== null) {
            $body['session_id'] = $sessionId;
        }
        $this->request('POST', '/events', $body);
    }

    /** Tell Fraudz whether a lead turned out "genuine" or "fraud". Genuine leads feed ad platform conversions. */
    public function reportOutcome(string $leadId, string $outcome): LeadResult
    {
        if (!in_array($outcome, ['genuine', 'fraud'], true)) {
            throw new \InvalidArgumentException("outcome must be 'genuine' or 'fraud'");
        }
        return new LeadResult($this->request('POST', '/leads/' . rawurlencode($leadId) . '/outcome', ['outcome' => $outcome]));
    }

    /** A browser's history on your site: sessions, IPs, devices and recent scores. */
    public function getVisitor(string $visitorId): Visitor
    {
        return new Visitor($this->request('GET', '/visitors/' . rawurlencode($visitorId)));
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->baseUrl . '/api/v1' . $path;
        $headers = [
            'Authorization' => 'Bearer ' . $this->secretKey,
            'Accept' => 'application/json',
            'User-Agent' => 'fraudz-php/' . self::VERSION . ' PHP/' . PHP_VERSION,
        ];
        $payload = null;
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            $payload = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        for ($attempt = 0; ; $attempt++) {
            try {
                $response = $this->transport->send($method, $url, $headers, $payload, $this->timeout);
            } catch (TransportException $e) {
                if ($attempt < $this->maxRetries) {
                    ($this->sleep)(self::delay($attempt));
                    continue;
                }
                throw new ApiConnectionException($e->getMessage(), 0, $e);
            }
            if (in_array($response->status, self::RETRY_STATUSES, true) && $attempt < $this->maxRetries) {
                ($this->sleep)(self::delay($attempt));
                continue;
            }
            return self::decode($response);
        }
    }

    /** @return array<string, mixed> */
    private static function decode(Response $response): array
    {
        $data = json_decode($response->body, true);
        if ($response->status >= 200 && $response->status < 300) {
            if (!is_array($data)) {
                throw new FraudzException('Unexpected response from Fraudz: ' . substr($response->body, 0, 100));
            }
            /** @var array<string, mixed> $data */
            return $data;
        }
        $message = 'error';
        if (is_array($data) && array_key_exists('detail', $data)) {
            $detail = $data['detail'];
            if (is_array($detail)) {  // validation errors: a list of {msg: ...}
                $parts = [];
                foreach ($detail as $item) {
                    $parts[] = is_array($item) && isset($item['msg']) && is_scalar($item['msg']) ? (string) $item['msg'] : json_encode($item);
                }
                $message = implode('; ', $parts);
            } elseif (is_scalar($detail)) {
                $message = (string) $detail;
            }
        } elseif ($response->body !== '') {
            $message = substr($response->body, 0, 200);
        }
        throw ApiException::forStatus($response->status, $message, $data ?? $response->body);
    }

    private static function delay(int $attempt): float
    {
        return min(2.0, 0.25 * (2 ** $attempt)) + mt_rand(0, 100) / 1000;
    }
}

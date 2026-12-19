<?php

declare(strict_types=1);

namespace Fraudz\Result;

/** @internal Safe readers for decoded JSON. */
final class Value
{
    /** @param array<string, mixed> $d */
    public static function str(array $d, string $key): string
    {
        $v = $d[$key] ?? '';
        return is_scalar($v) ? (string) $v : '';
    }

    /** @param array<string, mixed> $d */
    public static function strOrNull(array $d, string $key): ?string
    {
        $v = $d[$key] ?? null;
        return is_scalar($v) ? (string) $v : null;
    }

    /** @param array<string, mixed> $d */
    public static function int(array $d, string $key): int
    {
        $v = $d[$key] ?? 0;
        return is_numeric($v) ? (int) $v : 0;
    }

    /** @param array<string, mixed> $d */
    public static function intOrNull(array $d, string $key): ?int
    {
        $v = $d[$key] ?? null;
        return is_numeric($v) ? (int) $v : null;
    }

    /**
     * @param array<string, mixed> $d
     * @return array<string, mixed>
     */
    public static function map(array $d, string $key): array
    {
        $v = $d[$key] ?? [];
        /** @var array<string, mixed> */
        return is_array($v) ? $v : [];
    }
}

<?php

declare(strict_types=1);

namespace Fraudz\Result;

/** One reason behind a score, with the points it added. */
final class Reason
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly string $code,
        public readonly int $points,
        public readonly string $label,
        public readonly array $raw = [],
    ) {
    }

    /** @param array<string, mixed> $d */
    public static function fromArray(array $d): self
    {
        return new self(Value::str($d, 'code'), Value::int($d, 'points'), Value::str($d, 'label'), $d);
    }

    /**
     * @param mixed $items
     * @return list<Reason>
     */
    public static function list(mixed $items): array
    {
        $out = [];
        foreach (is_array($items) ? $items : [] as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $item */
                $out[] = self::fromArray($item);
            }
        }
        return $out;
    }
}

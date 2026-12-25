<?php

declare(strict_types=1);

namespace Exa\Websets\Searches;

use JsonSerializable;
use stdClass;

/**
 * Webset search charges in US dollars.
 */
readonly class CostDollars implements JsonSerializable
{
    /**
     * @param float|null $agentCompute Agent compute.
     * @param float|null $emails Emails.
     * @param float|null $phoneNumbers Phone numbers.
     * @param float|null $search Search configuration.
     * @param float|null $total Total.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public ?float $agentCompute,
        public ?float $emails,
        public ?float $phoneNumbers,
        public ?float $search,
        public ?float $total,
        private stdClass $raw,
    ) {}

    /**
     * Decode a Websets response.
     *
     * @internal
     */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            self::amount($value->agentCompute ?? null),
            self::amount($value->emails ?? null),
            self::amount($value->phoneNumbers ?? null),
            self::amount($value->search ?? null),
            self::amount($value->total ?? null),
            $value,
        );
    }

    private static function amount(mixed $value): ?float
    {
        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

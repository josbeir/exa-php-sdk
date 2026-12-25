<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Values extracted for a single enrichment.
 */
readonly class EnrichmentResult implements JsonSerializable
{
    /**
     * @param string|null $enrichmentId Enrichment id.
     * @param string|null $format Desired result format.
     * @param string|null $object Object.
     * @param string|null $reasoning Reasoning.
     * @param list<Reference> $references References.
     * @param list<string>|null $result Result.
     * @param string|null $status Current state.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public ?string $enrichmentId,
        public ?string $format,
        public ?string $object,
        public ?string $reasoning,
        public array $references,
        public ?array $result,
        public ?string $status,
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
            Wire::string($value->enrichmentId ?? null),
            Wire::string($value->format ?? null),
            Wire::string($value->object ?? null),
            Wire::string($value->reasoning ?? null),
            ($value->references ?? null) !== null
                ? array_map(Reference::fromWire(...), Wire::requiredObjects($value->references, 'references'))
                : [],
            Wire::strings($value->result ?? null),
            Wire::string($value->status ?? null),
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * A Webset item or preview with entity-specific details.
 */
readonly class Item implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param string|null $websetId Webset id.
     * @param Properties|null $properties Properties.
     * @param string|null $source Source.
     * @param string|null $sourceId Identifier of the originating search or import.
     * @param list<Evaluation> $evaluations Evaluations.
     * @param list<EnrichmentResult>|null $enrichments Enrichments.
     * @param string|null $createdAt Created at.
     * @param string|null $updatedAt Updated at.
     * @param string|null $object Object.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public ?string $websetId,
        public ?Properties $properties,
        public ?string $source,
        public ?string $sourceId,
        public array $evaluations,
        public ?array $enrichments,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $object,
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
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::string($value->websetId ?? null),
            ($value->properties ?? null) instanceof stdClass ? Properties::fromWire($value->properties) : null,
            Wire::string($value->source ?? null),
            Wire::string($value->sourceId ?? null),
            ($value->evaluations ?? null) !== null
                ? array_map(Evaluation::fromWire(...), Wire::requiredObjects($value->evaluations, 'evaluations'))
                : [],
            ($value->enrichments ?? null) !== null
                ? array_map(EnrichmentResult::fromWire(...), Wire::requiredObjects($value->enrichments, 'enrichments'))
                : null,
            Wire::string($value->createdAt ?? null),
            Wire::string($value->updatedAt ?? null),
            Wire::string($value->object ?? null),
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

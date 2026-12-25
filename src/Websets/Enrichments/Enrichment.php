<?php

declare(strict_types=1);

namespace Exa\Websets\Enrichments;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * An enrichment configured on a Webset.
 */
readonly class Enrichment implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param string $status Current state.
     * @param string|null $websetId Webset id.
     * @param string|null $description Description.
     * @param string|null $format Desired result format.
     * @param string|null $instructions Instructions.
     * @param stdClass|null $metadata Application metadata.
     * @param list<stdClass>|null $options Available choices.
     * @param string|null $title Title.
     * @param string|null $createdAt Created at.
     * @param string|null $updatedAt Updated at.
     * @param string|null $object Object.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public string $status,
        public ?string $websetId,
        public ?string $description,
        public ?string $format,
        public ?string $instructions,
        public ?stdClass $metadata,
        public ?array $options,
        public ?string $title,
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
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::string($value->websetId ?? null),
            Wire::string($value->description ?? null),
            Wire::string($value->format ?? null),
            Wire::string($value->instructions ?? null),
            Wire::object($value->metadata ?? null),
            ($value->options ?? null) !== null ? Wire::requiredObjects($value->options, 'options') : null,
            Wire::string($value->title ?? null),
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

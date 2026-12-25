<?php

declare(strict_types=1);

namespace Exa\Websets;

use Exa\Internal\Wire;
use Exa\Websets\Items\Item;
use JsonSerializable;
use stdClass;

/**
 * Proposed search, enrichment suggestions and sample items.
 */
readonly class Preview implements JsonSerializable
{
    /**
     * @param stdClass|null $search Search configuration.
     * @param list<stdClass> $enrichments Enrichments.
     * @param list<Item> $items Expanded items when requested.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public ?stdClass $search,
        public array $enrichments,
        public array $items,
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
            Wire::object($value->search ?? null),
            ($value->enrichments ?? null) !== null ? Wire::requiredObjects($value->enrichments, 'enrichments') : [],
            ($value->items ?? null) !== null
                ? array_map(Item::fromWire(...), Wire::requiredObjects($value->items, 'items'))
                : [],
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

<?php

declare(strict_types=1);

namespace Exa\Websets;

use Exa\Internal\Wire;
use Exa\Websets\Enrichments\Enrichment;
use Exa\Websets\Imports\Import;
use Exa\Websets\Items\Item;
use Exa\Websets\Monitors\Monitor;
use Exa\Websets\Searches\Search;
use JsonSerializable;
use stdClass;

/**
 * A collection of matching entities and the work running on it.
 */
readonly class Webset implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param string $status Current state.
     * @param string|null $title Title.
     * @param string|null $externalId Identifier supplied by the application.
     * @param string|null $dashboardUrl Dashboard url.
     * @param stdClass|null $metadata Application metadata.
     * @param string|null $createdAt Created at.
     * @param string|null $updatedAt Updated at.
     * @param string|null $object Object.
     * @param list<Search> $searches Searches.
     * @param list<Enrichment> $enrichments Enrichments.
     * @param list<Import> $imports Imports.
     * @param list<Monitor> $monitors Monitors.
     * @param list<stdClass> $excludes Excludes.
     * @param list<Item>|null $items Expanded items when requested.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public string $status,
        public ?string $title,
        public ?string $externalId,
        public ?string $dashboardUrl,
        public ?stdClass $metadata,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $object,
        public array $searches,
        public array $enrichments,
        public array $imports,
        public array $monitors,
        public array $excludes,
        public ?array $items,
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
            Wire::string($value->title ?? null),
            Wire::string($value->externalId ?? null),
            Wire::string($value->dashboardUrl ?? null),
            Wire::object($value->metadata ?? null),
            Wire::string($value->createdAt ?? null),
            Wire::string($value->updatedAt ?? null),
            Wire::string($value->object ?? null),
            ($value->searches ?? null) !== null
                ? array_map(Search::fromWire(...), Wire::requiredObjects($value->searches, 'searches'))
                : [],
            ($value->enrichments ?? null) !== null
                ? array_map(Enrichment::fromWire(...), Wire::requiredObjects($value->enrichments, 'enrichments'))
                : [],
            ($value->imports ?? null) !== null
                ? array_map(Import::fromWire(...), Wire::requiredObjects($value->imports, 'imports'))
                : [],
            ($value->monitors ?? null) !== null
                ? array_map(Monitor::fromWire(...), Wire::requiredObjects($value->monitors, 'monitors'))
                : [],
            ($value->excludes ?? null) !== null ? Wire::requiredObjects($value->excludes, 'excludes') : [],
            ($value->items ?? null) !== null
                ? array_map(Item::fromWire(...), Wire::requiredObjects($value->items, 'items'))
                : null,
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

<?php

declare(strict_types=1);

namespace Exa\Websets\Enrichments;

use Exa\Omitted;
use JsonSerializable;
use stdClass;

/**
 * Change an enrichment and optionally clear its metadata.
 */
readonly class UpdateEnrichment implements JsonSerializable
{
    /**
     * @param string|Omitted $description Description.
     * @param Format|Omitted $format Desired result format.
     * @param list<Option>|Omitted $options Available choices.
     * @param stdClass|Omitted|null $metadata Application metadata.
     */
    public function __construct(
        public string|Omitted $description = Omitted::Value,
        public Format|Omitted $format = Omitted::Value,
        public array|Omitted $options = Omitted::Value,
        public stdClass|Omitted|null $metadata = Omitted::Value,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return (object) array_filter(
            get_object_vars($this),
            static fn(mixed $field): bool => $field !== Omitted::Value,
        );
    }
}

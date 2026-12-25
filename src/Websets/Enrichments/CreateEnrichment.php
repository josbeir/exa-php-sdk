<?php

declare(strict_types=1);

namespace Exa\Websets\Enrichments;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Information to extract from each item.
 */
readonly class CreateEnrichment implements JsonSerializable
{
    /**
     * @param string $description Description.
     * @param Format|null $format Desired result format.
     * @param list<Option>|null $options Available choices.
     * @param stdClass|null $metadata Application metadata.
     */
    public function __construct(
        public string $description,
        public ?Format $format = null,
        public ?array $options = null,
        public ?stdClass $metadata = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

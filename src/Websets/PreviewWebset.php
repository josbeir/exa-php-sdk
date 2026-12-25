<?php

declare(strict_types=1);

namespace Exa\Websets;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Preview the interpretation of a search before creating a Webset.
 */
readonly class PreviewWebset implements JsonSerializable
{
    /**
     * @param string $query Search instructions.
     * @param int $count Number of records.
     * @param Entity|null $entity Kind of result to find.
     */
    public function __construct(
        public string $query,
        public int $count,
        public ?Entity $entity = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return (object) ['search' => Wire::present(get_object_vars($this))];
    }
}

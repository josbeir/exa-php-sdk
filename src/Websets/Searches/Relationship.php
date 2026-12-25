<?php

declare(strict_types=1);

namespace Exa\Websets\Searches;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Relationship to find for each source item.
 */
readonly class Relationship implements JsonSerializable
{
    /**
     * @param string $definition Definition.
     * @param int $limit Limit.
     */
    public function __construct(
        public string $definition,
        public int $limit,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

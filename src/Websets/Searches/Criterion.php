<?php

declare(strict_types=1);

namespace Exa\Websets\Searches;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * One requirement for search results.
 */
readonly class Criterion implements JsonSerializable
{
    /**
     * @param string $description Description.
     */
    public function __construct(
        public string $description,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

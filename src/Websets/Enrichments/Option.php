<?php

declare(strict_types=1);

namespace Exa\Websets\Enrichments;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * A choice for an options enrichment.
 */
readonly class Option implements JsonSerializable
{
    /**
     * @param string $label Label.
     */
    public function __construct(
        public string $label,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

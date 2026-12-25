<?php

declare(strict_types=1);

namespace Exa\Websets;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * A collection to include or exclude.
 */
readonly class Source implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param SourceType $source Source.
     */
    public function __construct(
        public string $id,
        public SourceType $source,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

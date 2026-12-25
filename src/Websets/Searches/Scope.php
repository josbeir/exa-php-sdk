<?php

declare(strict_types=1);

namespace Exa\Websets\Searches;

use Exa\Internal\Wire;
use Exa\Websets\SourceType;
use JsonSerializable;
use stdClass;

/**
 * A source to restrict the search to, optionally by relationship.
 */
readonly class Scope implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param SourceType $source Source.
     * @param Relationship|null $relationship Relationship.
     */
    public function __construct(
        public string $id,
        public SourceType $source,
        public ?Relationship $relationship = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

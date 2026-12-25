<?php

declare(strict_types=1);

namespace Exa\Websets;

use Exa\Omitted;
use JsonSerializable;
use stdClass;

/**
 * Replace metadata, clear it with null or omit it.
 */
readonly class UpdateWebset implements JsonSerializable
{
    /**
     * @param stdClass|Omitted|null $metadata Application metadata.
     */
    public function __construct(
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

<?php

declare(strict_types=1);

namespace Exa\Websets;

use Exa\Internal\Wire;
use InvalidArgumentException;
use JsonSerializable;
use stdClass;

/**
 * The entity to find or import. Supply a description for custom entities.
 */
readonly class Entity implements JsonSerializable
{
    /**
     * @param EntityType $type Resource variant.
     * @param string|null $description Description.
     */
    public function __construct(
        public EntityType $type,
        public ?string $description = null,
    ) {
        if ($type === EntityType::Custom && $description === null) {
            throw new InvalidArgumentException('A custom entity requires a description.');
        }
    }

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

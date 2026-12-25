<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Profile and employer of a person.
 */
readonly class Person implements JsonSerializable
{
    /**
     * @param string|null $name Name.
     * @param string|null $location Location.
     * @param string|null $pictureUrl Picture url.
     * @param string|null $position Position.
     * @param Company|null $company Company.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public ?string $name,
        public ?string $location,
        public ?string $pictureUrl,
        public ?string $position,
        public ?Company $company,
        private stdClass $raw,
    ) {}

    /**
     * Decode a Websets response.
     *
     * @internal
     */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::string($value->name ?? null),
            Wire::string($value->location ?? null),
            Wire::string($value->pictureUrl ?? null),
            Wire::string($value->position ?? null),
            ($value->company ?? null) instanceof stdClass ? Company::fromWire($value->company) : null,
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

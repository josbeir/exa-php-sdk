<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Company details for a result or employer.
 */
readonly class Company implements JsonSerializable
{
    /**
     * @param string|null $name Name.
     * @param string|null $about About.
     * @param int|null $employees Employees.
     * @param string|null $industry Industry.
     * @param string|null $location Location.
     * @param string|null $logoUrl Logo url.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public ?string $name,
        public ?string $about,
        public ?int $employees,
        public ?string $industry,
        public ?string $location,
        public ?string $logoUrl,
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
            Wire::string($value->about ?? null),
            is_int($value->employees ?? null) ? $value->employees : null,
            Wire::string($value->industry ?? null),
            Wire::string($value->location ?? null),
            Wire::string($value->logoUrl ?? null),
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

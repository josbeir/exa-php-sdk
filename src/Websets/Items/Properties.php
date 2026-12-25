<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * The entity details for an item, discriminated by type.
 */
readonly class Properties implements JsonSerializable
{
    /**
     * @param string $type Resource variant.
     * @param string|null $url Url.
     * @param string|null $description Description.
     * @param string|null $content Content.
     * @param Company|null $company Company.
     * @param Person|null $person Person.
     * @param Publication|null $article Article.
     * @param Publication|null $custom Custom.
     * @param Publication|null $researchPaper Research paper.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $type,
        public ?string $url,
        public ?string $description,
        public ?string $content,
        public ?Company $company,
        public ?Person $person,
        public ?Publication $article,
        public ?Publication $custom,
        public ?Publication $researchPaper,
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
            Wire::requiredString($value->type ?? null, 'type'),
            Wire::string($value->url ?? null),
            Wire::string($value->description ?? null),
            Wire::string($value->content ?? null),
            ($value->company ?? null) instanceof stdClass ? Company::fromWire($value->company) : null,
            ($value->person ?? null) instanceof stdClass ? Person::fromWire($value->person) : null,
            ($value->article ?? null) instanceof stdClass ? Publication::fromWire($value->article) : null,
            ($value->custom ?? null) instanceof stdClass ? Publication::fromWire($value->custom) : null,
            ($value->researchPaper ?? null) instanceof stdClass ? Publication::fromWire($value->researchPaper) : null,
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

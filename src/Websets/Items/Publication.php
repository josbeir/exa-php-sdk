<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Article, custom result or research paper details.
 */
readonly class Publication implements JsonSerializable
{
    /**
     * @param string|null $author Author.
     * @param string|null $publishedAt Published at.
     * @param string|null $title Title.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public ?string $author,
        public ?string $publishedAt,
        public ?string $title,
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
            Wire::string($value->author ?? null),
            Wire::string($value->publishedAt ?? null),
            Wire::string($value->title ?? null),
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

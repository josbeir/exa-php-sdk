<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Source used to evaluate or enrich an item.
 */
readonly class Reference implements JsonSerializable
{
    /**
     * @param string|null $url Url.
     * @param string|null $title Title.
     * @param string|null $snippet Snippet.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public ?string $url,
        public ?string $title,
        public ?string $snippet,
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
            Wire::string($value->url ?? null),
            Wire::string($value->title ?? null),
            Wire::string($value->snippet ?? null),
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

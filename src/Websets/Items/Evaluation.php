<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Evidence for an individual search criterion.
 */
readonly class Evaluation implements JsonSerializable
{
    /**
     * @param string|null $criterion Criterion.
     * @param string|null $reasoning Reasoning.
     * @param string|null $satisfied Satisfied.
     * @param list<Reference> $references References.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public ?string $criterion,
        public ?string $reasoning,
        public ?string $satisfied,
        public array $references,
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
            Wire::string($value->criterion ?? null),
            Wire::string($value->reasoning ?? null),
            Wire::string($value->satisfied ?? null),
            ($value->references ?? null) !== null
                ? array_map(Reference::fromWire(...), Wire::requiredObjects($value->references, 'references'))
                : [],
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

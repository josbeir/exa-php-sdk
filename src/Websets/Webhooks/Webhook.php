<?php

declare(strict_types=1);

namespace Exa\Websets\Webhooks;

use Exa\Internal\Wire;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * An event subscription. Store the signing secret securely when returned.
 */
readonly class Webhook implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param string $status Current state.
     * @param string|null $url Url.
     * @param list<string> $events Events.
     * @param stdClass|null $metadata Application metadata.
     * @param string|null $secret Webhook signing secret.
     * @param string|null $createdAt Created at.
     * @param string|null $updatedAt Updated at.
     * @param string|null $object Object.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public string $status,
        public ?string $url,
        public array $events,
        public ?stdClass $metadata,
        #[SensitiveParameter]
        public ?string $secret,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $object,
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
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::string($value->url ?? null),
            Wire::strings($value->events ?? null),
            Wire::object($value->metadata ?? null),
            Wire::string($value->secret ?? null),
            Wire::string($value->createdAt ?? null),
            Wire::string($value->updatedAt ?? null),
            Wire::string($value->object ?? null),
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

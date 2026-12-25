<?php

declare(strict_types=1);

namespace Exa\Websets\Imports;

use Exa\Internal\Wire;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * An import and its processing state, including upload details on creation.
 */
readonly class Import implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param string $status Current state.
     * @param int|null $count Number of records.
     * @param stdClass|null $entity Kind of result to find.
     * @param string|null $failedAt Failed at.
     * @param string|null $failedMessage Failed message.
     * @param string|null $failedReason Failed reason.
     * @param string|null $format Desired result format.
     * @param stdClass|null $metadata Application metadata.
     * @param string|null $title Title.
     * @param string|null $createdAt Created at.
     * @param string|null $updatedAt Updated at.
     * @param string|null $object Object.
     * @param string|null $uploadUrl Upload url.
     * @param string|null $uploadValidUntil Upload valid until.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public string $status,
        public ?int $count,
        public ?stdClass $entity,
        public ?string $failedAt,
        public ?string $failedMessage,
        public ?string $failedReason,
        public ?string $format,
        public ?stdClass $metadata,
        public ?string $title,
        public ?string $createdAt,
        public ?string $updatedAt,
        public ?string $object,
        #[SensitiveParameter]
        public ?string $uploadUrl,
        public ?string $uploadValidUntil,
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
            is_int($value->count ?? null) ? $value->count : null,
            Wire::object($value->entity ?? null),
            Wire::string($value->failedAt ?? null),
            Wire::string($value->failedMessage ?? null),
            Wire::string($value->failedReason ?? null),
            Wire::string($value->format ?? null),
            Wire::object($value->metadata ?? null),
            Wire::string($value->title ?? null),
            Wire::string($value->createdAt ?? null),
            Wire::string($value->updatedAt ?? null),
            Wire::string($value->object ?? null),
            Wire::string($value->uploadUrl ?? null),
            Wire::string($value->uploadValidUntil ?? null),
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

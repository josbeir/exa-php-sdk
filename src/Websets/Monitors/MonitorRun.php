<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * One execution of a Webset monitor.
 */
readonly class MonitorRun implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param string $status Current state.
     * @param string|null $monitorId Monitor id.
     * @param string|null $type Resource variant.
     * @param string|null $canceledAt Canceled at.
     * @param string|null $completedAt Completed at.
     * @param string|null $failedAt Failed at.
     * @param string|null $failedReason Failed reason.
     * @param string|null $createdAt Created at.
     * @param string|null $updatedAt Updated at.
     * @param string|null $object Object.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public string $status,
        public ?string $monitorId,
        public ?string $type,
        public ?string $canceledAt,
        public ?string $completedAt,
        public ?string $failedAt,
        public ?string $failedReason,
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
            Wire::string($value->monitorId ?? null),
            Wire::string($value->type ?? null),
            Wire::string($value->canceledAt ?? null),
            Wire::string($value->completedAt ?? null),
            Wire::string($value->failedAt ?? null),
            Wire::string($value->failedReason ?? null),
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

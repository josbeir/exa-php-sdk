<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * A scheduled Webset search.
 */
readonly class Monitor implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param string $status Current state.
     * @param string|null $websetId Webset id.
     * @param stdClass|null $behavior How to handle existing results.
     * @param stdClass|null $cadence Cadence.
     * @param MonitorRun|null $lastRun Last run.
     * @param stdClass|null $metadata Application metadata.
     * @param string|null $nextRunAt Next run at.
     * @param string|null $createdAt Created at.
     * @param string|null $updatedAt Updated at.
     * @param string|null $object Object.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public string $status,
        public ?string $websetId,
        public ?stdClass $behavior,
        public ?stdClass $cadence,
        public ?MonitorRun $lastRun,
        public ?stdClass $metadata,
        public ?string $nextRunAt,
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
            Wire::string($value->websetId ?? null),
            Wire::object($value->behavior ?? null),
            Wire::object($value->cadence ?? null),
            ($value->lastRun ?? null) instanceof stdClass ? MonitorRun::fromWire($value->lastRun) : null,
            Wire::object($value->metadata ?? null),
            Wire::string($value->nextRunAt ?? null),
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

<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Pagination;
use Exa\Internal\Wire;
use Exa\Page;
use JsonSerializable;
use stdClass;

/**
 * An execution of a Search or URL Monitor.
 */
readonly class MonitorRun implements JsonSerializable
{
    /**
     * Represent a monitor run and any available output.
     *
     * @param string $id Monitor run identifier.
     * @param string|null $monitorId ID of the owning monitor, when returned.
     * @param string $status Current state returned by Exa.
     * @param stdClass|null $output Original output object, when available.
     * @param string|null $failReason Failure reason, when available.
     * @param string|null $createdAt Run creation timestamp.
     * @param string|null $completedAt Run completion timestamp.
     * @param stdClass $raw Original response object retained for serialization.
     * @param string|null $type Monitor type returned by Exa. Older Search Monitor responses may omit it.
     * @param Page<UrlChange>|null $urlResults A page of URL checks from a run with output.
     */
    public function __construct(
        public string $id,
        public ?string $monitorId,
        public string $status,
        public ?stdClass $output,
        public ?string $failReason,
        public ?string $createdAt,
        public ?string $completedAt,
        private stdClass $raw,
        public ?string $type = null,
        public ?Page $urlResults = null,
    ) {}

    /**
     * Decode the typed fields and retain the full server representation.
     *
     * @internal
     * @param stdClass $value Decoded server response to map into the SDK value.
     */
    public static function fromWire(stdClass $value): self
    {
        $type = Wire::string($value->type ?? null);
        $output = Wire::object($value->output ?? null);
        $urlResults =
            $type === 'url' && $output instanceof stdClass
                ? Pagination::page($output, UrlChange::fromWire(...), itemsField: 'results')
                : null;

        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::string($value->monitorId ?? null),
            Wire::requiredString($value->status ?? null, 'status'),
            $output,
            Wire::string($value->failReason ?? null),
            Wire::string($value->createdAt ?? null),
            Wire::string($value->completedAt ?? null),
            $value,
            $type,
            $urlResults,
        );
    }

    /**
     * Return the full server representation, including additional fields.
     */
    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use SensitiveParameter;
use stdClass;

/**
 * A scheduled Search or URL Monitor.
 */
readonly class Monitor implements JsonSerializable
{
    /**
     * Represent a monitor and its current configuration.
     *
     * @param string $id Monitor identifier.
     * @param string $status Current state returned by Exa.
     * @param string|null $name Display name, when set.
     * @param stdClass|null $search Saved search configuration.
     * @param stdClass|null $trigger Current run schedule.
     * @param stdClass|null $webhook Webhook destination and event settings.
     * @param string|null $webhookSecret Secret for verifying webhook signatures, when returned.
     * @param string|null $nextRunAt Scheduled time of the next run.
     * @param stdClass $raw Original response object retained for serialization.
     * @param string|null $type Monitor type returned by Exa. Older Search Monitor responses may omit it.
     * @param string|null $url The page checked by a single-URL monitor, when returned.
     * @param list<string>|null $urls Pages checked by a URL Monitor, when returned as a list.
     * @param string|null $instructions Criteria for reporting changes to a URL Monitor's pages.
     * @param stdClass|null $outputSchema Optional schema for the monitor's output.
     */
    public function __construct(
        public string $id,
        public string $status,
        public ?string $name,
        public ?stdClass $search,
        public ?stdClass $trigger,
        public ?stdClass $webhook,
        #[SensitiveParameter]
        public ?string $webhookSecret,
        public ?string $nextRunAt,
        private stdClass $raw,
        public ?string $type = null,
        public ?string $url = null,
        public ?array $urls = null,
        public ?string $instructions = null,
        public ?stdClass $outputSchema = null,
    ) {}

    /**
     * Decode the typed fields and retain the full server representation.
     *
     * @internal
     * @param stdClass $value Decoded server response to map into the SDK value.
     */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::string($value->name ?? null),
            Wire::object($value->search ?? null),
            Wire::object($value->trigger ?? null),
            Wire::object($value->webhook ?? null),
            Wire::string($value->webhookSecret ?? null),
            Wire::string($value->nextRunAt ?? null),
            $value,
            Wire::string($value->type ?? null),
            Wire::string($value->url ?? null),
            is_array($value->urls ?? null) ? Wire::strings($value->urls) : null,
            Wire::string($value->instructions ?? null),
            Wire::object($value->outputSchema ?? null),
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

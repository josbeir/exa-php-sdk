<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Omitted;
use InvalidArgumentException;
use JsonSerializable;
use stdClass;

/**
 * Partial update to a URL Monitor.
 */
readonly class UpdateUrlMonitor implements JsonSerializable
{
    /**
     * Set the fields to change and leave the other fields omitted.
     *
     * @param string|Omitted $url Replace the monitored pages with a single HTTP or HTTPS URL.
     * @param array<int, string>|Omitted $urls Replace the monitored pages with this list of up to 100 unique URLs.
     * @param string|Omitted|null $instructions New matching instructions, or null to clear them. Either resets the baseline.
     * @param string|Omitted|null $name New display name, or null to clear it.
     * @param string|Omitted $status New monitor state to request.
     * @param Trigger|Omitted|null $trigger New schedule, or null to clear it.
     * @param stdClass|Omitted|null $outputSchema New change summary schema, or null to clear it.
     * @param stdClass|Omitted|null $metadata New application metadata, or null to clear it.
     * @param Webhook|stdClass|Omitted $webhook Full delivery configuration or a partial webhook object.
     * @throws InvalidArgumentException If both URL fields are set, or urls is empty or associative.
     */
    public function __construct(
        public string|Omitted $url = Omitted::Value,
        public array|Omitted $urls = Omitted::Value,
        public string|Omitted|null $instructions = Omitted::Value,
        public string|Omitted|null $name = Omitted::Value,
        public string|Omitted $status = Omitted::Value,
        public Trigger|Omitted|null $trigger = Omitted::Value,
        public stdClass|Omitted|null $outputSchema = Omitted::Value,
        public stdClass|Omitted|null $metadata = Omitted::Value,
        public Webhook|stdClass|Omitted $webhook = Omitted::Value,
    ) {
        if ($url !== Omitted::Value && $urls !== Omitted::Value) {
            throw new InvalidArgumentException('Specify at most one of url or urls.');
        }
        if (is_array($urls) && ($urls === [] || !array_is_list($urls))) {
            throw new InvalidArgumentException('urls must be a non-empty list.');
        }
    }

    /**
     * Return the update body, including explicitly null fields.
     */
    public function jsonSerialize(): stdClass
    {
        return (object) array_filter(
            get_object_vars($this),
            static fn(mixed $field): bool => $field !== Omitted::Value,
        );
    }
}

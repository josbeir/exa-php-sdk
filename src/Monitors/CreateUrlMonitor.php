<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Wire;
use InvalidArgumentException;
use JsonSerializable;
use stdClass;

/**
 * Parameters for monitoring changes to one or more web pages.
 */
readonly class CreateUrlMonitor implements JsonSerializable
{
    /**
     * Configure the pages, schedule, and delivery for a URL Monitor.
     *
     * @param Webhook $webhook Destination for run notifications.
     * @param string|null $url A single HTTP or HTTPS URL to check.
     * @param array<int, string>|null $urls List of up to 100 unique HTTP or HTTPS URLs to check.
     * @param string|null $instructions Report changes matching these instructions. Omit to report any text change.
     * @param string|null $name Optional display name.
     * @param Trigger|null $trigger Recurring schedule. Omit for the server default.
     * @param stdClass|null $outputSchema Optional JSON Schema for the change summary.
     * @param stdClass|null $metadata Application-supplied key-value pairs.
     * @throws InvalidArgumentException If neither or both URL fields are set, or urls is empty or associative.
     */
    public function __construct(
        public Webhook $webhook,
        public ?string $url = null,
        public ?array $urls = null,
        public ?string $instructions = null,
        public ?string $name = null,
        public ?Trigger $trigger = null,
        public ?stdClass $outputSchema = null,
        public ?stdClass $metadata = null,
    ) {
        if (($url === null) === ($urls === null)) {
            throw new InvalidArgumentException('Specify exactly one of url or urls.');
        }
        if ($urls !== null && ($urls === [] || !array_is_list($urls))) {
            throw new InvalidArgumentException('urls must be a non-empty list.');
        }
    }

    /**
     * Convert the monitor configuration to Exa's wire format.
     */
    public function jsonSerialize(): stdClass
    {
        return Wire::present(['type' => 'url', ...get_object_vars($this)]);
    }
}

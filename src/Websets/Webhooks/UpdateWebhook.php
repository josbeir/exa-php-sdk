<?php

declare(strict_types=1);

namespace Exa\Websets\Webhooks;

use Exa\Internal\Wire;
use Exa\Websets\Events\EventType;
use JsonSerializable;
use stdClass;

/**
 * Update a subscription, preserving omitted fields.
 */
readonly class UpdateWebhook implements JsonSerializable
{
    /**
     * @param string|null $url Url.
     * @param list<EventType>|null $events Events.
     * @param stdClass|null $metadata Application metadata.
     */
    public function __construct(
        public ?string $url = null,
        public ?array $events = null,
        public ?stdClass $metadata = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

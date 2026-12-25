<?php

declare(strict_types=1);

namespace Exa\Websets\Webhooks;

use Exa\Internal\Wire;
use Exa\Websets\Events\EventType;
use JsonSerializable;
use stdClass;

/**
 * Subscribe an endpoint to Websets events.
 */
readonly class CreateWebhook implements JsonSerializable
{
    /**
     * @param string $url Url.
     * @param list<EventType> $events Events.
     * @param stdClass|null $metadata Application metadata.
     */
    public function __construct(
        public string $url,
        public array $events,
        public ?stdClass $metadata = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

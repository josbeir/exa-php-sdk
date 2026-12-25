<?php

declare(strict_types=1);

namespace Exa\Websets\Webhooks;

use Exa\PageOptions;
use Exa\Websets\Events\EventType;

/**
 * Pagination and filters for webhooks.
 */
readonly class AttemptPageOptions extends PageOptions
{
    /**
     * @param EventType|null $eventType Event type.
     * @param bool|null $successful Successful.
     */
    public function __construct(
        ?string $cursor = null,
        ?int $limit = null,
        public ?EventType $eventType = null,
        public ?bool $successful = null,
    ) {
        parent::__construct($cursor, $limit);
    }

    /**
     * @internal
     * @return array<string, scalar|list<scalar>|null>
     */
    public function filters(): array
    {
        return [...parent::query(), 'eventType' => $this->eventType?->value, 'successful' => $this->successful];
    }
}

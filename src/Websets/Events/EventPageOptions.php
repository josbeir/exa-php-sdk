<?php

declare(strict_types=1);

namespace Exa\Websets\Events;

use Exa\PageOptions;

/**
 * Pagination and filters for events.
 */
readonly class EventPageOptions extends PageOptions
{
    /**
     * @param list<EventType>|null $types Types.
     */
    public function __construct(
        ?string $cursor = null,
        ?int $limit = null,
        public ?array $types = null,
    ) {
        parent::__construct($cursor, $limit);
    }

    /**
     * @internal
     * @return array<string, scalar|list<scalar>|null>
     */
    public function filters(): array
    {
        return [
            ...parent::query(),
            'types' => array_map(static fn(EventType $type): string => $type->value, $this->types ?? []),
        ];
    }
}

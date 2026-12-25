<?php

declare(strict_types=1);

namespace Exa\Websets\Events;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\Transport\RequestOptions;
use Generator;

/**
 * Read Websets notifications and filter by event type.
 */
class EventsClient
{
    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    /**
     * Read one page.
     * @return Page<Event>
     */
    public function list(?EventPageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json('GET', '/websets/v0/events', options: $options, query: $page?->filters() ?? []),
            Event::fromWire(...),
        );
    }

    /**
     * Fetch pages lazily as results are consumed.
     * @return Generator<int, Event>
     */
    public function listAll(?EventPageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        return Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /**
     * Collect all matching records in memory.
     * @return list<Event>
     */
    public function getAll(?EventPageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }

    public function get(string $id, ?RequestOptions $options = null): Event
    {
        return Event::fromWire($this->api->json('GET', '/websets/v0/events/' . rawurlencode($id), options: $options));
    }
}

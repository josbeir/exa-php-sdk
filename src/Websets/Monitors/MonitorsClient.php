<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\Transport\RequestOptions;
use Generator;

/**
 * Schedule and manage recurring Webset searches.
 */
class MonitorsClient
{
    /**
     * Manage Webset runs.
     */
    public readonly RunsClient $runs;

    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
    ) {
        $this->runs = new RunsClient($api);
    }

    public function create(CreateMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('POST', '/websets/v0/monitors', $params->jsonSerialize(), $options));
    }

    public function get(string $id, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json(
            'GET',
            '/websets/v0/monitors/' . rawurlencode($id),
            options: $options,
        ));
    }

    /**
     * Read one page.
     * @return Page<Monitor>
     */
    public function list(?MonitorPageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json('GET', '/websets/v0/monitors', options: $options, query: $page?->filters() ?? []),
            Monitor::fromWire(...),
        );
    }

    /**
     * Fetch pages lazily as results are consumed.
     * @return Generator<int, Monitor>
     */
    public function listAll(?MonitorPageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        return Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /**
     * Collect all matching records in memory.
     * @return list<Monitor>
     */
    public function getAll(?MonitorPageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }

    public function update(string $id, UpdateMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json(
            'PATCH',
            '/websets/v0/monitors/' . rawurlencode($id),
            $params->jsonSerialize(),
            $options,
        ));
    }

    public function delete(string $id, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json(
            'DELETE',
            '/websets/v0/monitors/' . rawurlencode($id),
            options: $options,
        ));
    }
}

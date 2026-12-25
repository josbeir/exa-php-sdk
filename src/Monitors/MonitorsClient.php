<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/**
 * Manage scheduled Search and URL Monitors.
 */
class MonitorsClient
{
    /**
     * Read monitor runs and their output.
     */
    public readonly RunsClient $runs;

    /**
     * Initialize the Monitors client and its runs resource.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     */
    public function __construct(
        private readonly Api $api,
    ) {
        $this->runs = new RunsClient($api);
    }

    /**
     * Schedule a new Search Monitor.
     *
     * @param CreateMonitor $params Search, schedule, and webhook settings.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function create(CreateMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('POST', '/monitors', $params->jsonSerialize(), $options));
    }

    /**
     * Schedule a monitor that checks web pages for changes.
     *
     * @param CreateUrlMonitor $params Pages, schedule, and webhook settings.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function createUrl(CreateUrlMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('POST', '/monitors', $params->jsonSerialize(), $options));
    }

    /**
     * Retrieve a monitor by ID.
     *
     * @param string $id ID of the monitor.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function get(string $id, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('GET', $this->path($id), options: $options));
    }

    /**
     * Update a Search Monitor.
     *
     * @param string $id ID of the Search Monitor.
     * @param UpdateMonitor $params Fields to update. Use Omitted::Value to leave a field untouched.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function update(string $id, UpdateMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('PATCH', $this->path($id), $params->jsonSerialize(), $options));
    }

    /**
     * Update a URL Monitor's configuration.
     *
     * @param string $id ID of the URL Monitor.
     * @param UpdateUrlMonitor $params Fields to update. Use Omitted::Value to leave a field untouched.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function updateUrl(string $id, UpdateUrlMonitor $params, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('PATCH', $this->path($id), $params->jsonSerialize(), $options));
    }

    /**
     * Delete a monitor and return its last state.
     *
     * @param string $id ID of the monitor.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function delete(string $id, ?RequestOptions $options = null): Monitor
    {
        return Monitor::fromWire($this->api->json('DELETE', $this->path($id), options: $options));
    }

    /**
     * Trigger a run immediately.
     *
     * @param string $id ID of the monitor.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function trigger(string $id, ?RequestOptions $options = null): TriggerResponse
    {
        $response = $this->api->json('POST', $this->path($id) . '/trigger', options: $options);

        return new TriggerResponse(($response->triggered ?? false) === true);
    }

    private function path(string $id): string
    {
        return '/monitors/' . rawurlencode($id);
    }

    /**
     * List one page of monitors. Exa defaults to Search Monitors.
     *
     * @param PageOptions|null $page Cursor, limit, and status. Use MonitorPageOptions to select monitor types.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<Monitor>
     */
    public function list(?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        $query = $page?->query('status') ?? [];
        if ($page instanceof MonitorPageOptions) {
            $query['type'] = $page->type->value;
        }

        return Pagination::page(
            $this->api->json('GET', '/monitors', options: $options, query: $query),
            Monitor::fromWire(...),
        );
    }

    /**
     * Iterate over monitors, fetching more pages as needed.
     *
     * @param PageOptions|null $page Cursor, limit, and status. Use MonitorPageOptions to select monitor types.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Generator<int, Monitor>
     */
    public function listAll(?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /**
     * Collect monitors across all pages.
     *
     * @param PageOptions|null $page Cursor, limit, and status. Use MonitorPageOptions to select monitor types.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return list<Monitor>
     */
    public function getAll(?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }
}

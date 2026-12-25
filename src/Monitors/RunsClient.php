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
 * Inspect executions of Search and URL Monitors.
 */
class RunsClient
{
    /**
     * Initialize the monitor runs client.
     *
     * @internal
     * @param Api $api Shared Exa request transport.
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    /**
     * Retrieve a specific monitor run.
     *
     * @param string $monitorId ID of the monitor.
     * @param string $runId ID of the run.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function get(string $monitorId, string $runId, ?RequestOptions $options = null): MonitorRun
    {
        return $this->getRun($monitorId, $runId, options: $options);
    }

    /**
     * Retrieve a URL Monitor run with a selected page of URL checks.
     *
     * @param string $monitorId ID of the URL Monitor.
     * @param string $runId ID of the run.
     * @param UrlRunOptions|null $page Filters and pagination for the checks within this run.
     * @param RequestOptions|null $options Overrides for this API request.
     */
    public function getUrl(
        string $monitorId,
        string $runId,
        ?UrlRunOptions $page = null,
        ?RequestOptions $options = null,
    ): MonitorRun {
        return $this->getRun($monitorId, $runId, $page, $options);
    }

    private function getRun(
        string $monitorId,
        string $runId,
        ?UrlRunOptions $page = null,
        ?RequestOptions $options = null,
    ): MonitorRun {
        $path = '/monitors/' . rawurlencode($monitorId) . '/runs/' . rawurlencode($runId);

        return MonitorRun::fromWire($this->api->json('GET', $path, options: $options, query: $page?->query() ?? []));
    }

    /**
     * List one page of runs for a monitor.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Page<MonitorRun>
     */
    public function list(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                '/monitors/' . rawurlencode($monitorId) . '/runs',
                options: $options,
                query: $page?->query() ?? [],
            ),
            MonitorRun::fromWire(...),
        );
    }

    /**
     * Iterate over runs for a monitor, fetching more pages as needed.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return Generator<int, MonitorRun>
     */
    public function listAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        yield from Pagination::all(
            fn(?RequestOptions $request): Page => $this->list($monitorId, $page, $request),
            $page,
            $options,
        );
    }

    /**
     * Collect runs for a monitor across all pages.
     *
     * @param string $monitorId ID of the monitor.
     * @param PageOptions|null $page Starting cursor, page size, and any filters supported by this endpoint.
     * @param RequestOptions|null $options Overrides for this API request.
     * @return list<MonitorRun>
     */
    public function getAll(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($monitorId, $page, $options), preserve_keys: false);
    }
}

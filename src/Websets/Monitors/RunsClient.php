<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;

/**
 * Inspect individual executions of a Webset monitor.
 */
class RunsClient
{
    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    /**
     * Read one page.
     * @return Page<MonitorRun>
     */
    public function list(string $monitorId, ?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                '/websets/v0/monitors/' . rawurlencode($monitorId) . '/runs',
                options: $options,
                query: $page?->query() ?? [],
            ),
            MonitorRun::fromWire(...),
        );
    }

    public function get(string $monitorId, string $runId, ?RequestOptions $options = null): MonitorRun
    {
        return MonitorRun::fromWire($this->api->json(
            'GET',
            '/websets/v0/monitors/' . rawurlencode($monitorId) . '/runs/' . rawurlencode($runId),
            options: $options,
        ));
    }
}

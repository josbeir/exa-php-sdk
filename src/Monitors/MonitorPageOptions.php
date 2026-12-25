<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\PageOptions;

/**
 * Pagination and filters for listing monitors by type.
 */
readonly class MonitorPageOptions extends PageOptions
{
    /**
     * Select the kinds of monitors to return.
     *
     * @param MonitorListType $type Include Search Monitors, URL Monitors, or both.
     * @param string|null $cursor Cursor from the previous page. Omit for the first page.
     * @param int|null $limit Positive maximum number of monitors per page.
     * @param string|null $status Status filter.
     */
    public function __construct(
        public MonitorListType $type,
        ?string $cursor = null,
        ?int $limit = null,
        ?string $status = null,
    ) {
        parent::__construct(cursor: $cursor, limit: $limit, status: $status);
    }
}

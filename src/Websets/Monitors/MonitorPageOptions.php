<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\PageOptions;

/**
 * Pagination and filters for monitors.
 */
readonly class MonitorPageOptions extends PageOptions
{
    /**
     * @param string|null $websetId Webset id.
     */
    public function __construct(
        ?string $cursor = null,
        ?int $limit = null,
        public ?string $websetId = null,
    ) {
        parent::__construct($cursor, $limit);
    }

    /**
     * @internal
     * @return array<string, scalar|list<scalar>|null>
     */
    public function filters(): array
    {
        return [...parent::query(), 'websetId' => $this->websetId];
    }
}

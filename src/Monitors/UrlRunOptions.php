<?php

declare(strict_types=1);

namespace Exa\Monitors;

use InvalidArgumentException;

/**
 * Pagination and filters for the page checks within a URL Monitor run.
 */
readonly class UrlRunOptions
{
    /**
     * Select a page of URL checks from one run.
     *
     * @param string|null $cursor Continuation cursor from the same run and hasChange filter.
     * @param int|null $limit Maximum number of checks per page, from 1 to 100. Exa defaults to 25.
     * @param bool|null $hasChange True for changed pages, false for unchanged or failed pages, null for all pages.
     * @throws InvalidArgumentException If the limit is outside the supported range.
     */
    public function __construct(
        public ?string $cursor = null,
        public ?int $limit = null,
        public ?bool $hasChange = null,
    ) {
        if ($limit !== null && ($limit < 1 || $limit > 100)) {
            throw new InvalidArgumentException('URL Monitor results limit must be between 1 and 100.');
        }
    }

    /**
     * Convert the result filters to query parameters.
     *
     * @internal
     * @return array{cursor: ?string, limit: ?int, hasChange: ?bool}
     */
    public function query(): array
    {
        return ['cursor' => $this->cursor, 'limit' => $this->limit, 'hasChange' => $this->hasChange];
    }
}

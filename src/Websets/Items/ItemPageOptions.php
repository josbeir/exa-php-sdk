<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\PageOptions;

/**
 * Pagination and filters for items.
 */
readonly class ItemPageOptions extends PageOptions
{
    /**
     * @param string|null $sourceId Identifier of the originating search or import.
     */
    public function __construct(
        ?string $cursor = null,
        ?int $limit = null,
        public ?string $sourceId = null,
    ) {
        parent::__construct($cursor, $limit);
    }

    /**
     * @internal
     * @return array<string, scalar|list<scalar>|null>
     */
    public function filters(): array
    {
        return [...parent::query(), 'sourceId' => $this->sourceId];
    }
}

<?php

declare(strict_types=1);

namespace Exa\Websets\Items;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\Transport\RequestOptions;
use Generator;

/**
 * Manage items within a Webset.
 */
class ItemsClient
{
    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    /**
     * Read one page.
     * @return Page<Item>
     */
    public function list(string $websetId, ?ItemPageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                '/websets/v0/websets/' . rawurlencode($websetId) . '/items',
                options: $options,
                query: $page?->filters() ?? [],
            ),
            Item::fromWire(...),
        );
    }

    /**
     * Fetch pages lazily as results are consumed.
     * @return Generator<int, Item>
     */
    public function listAll(string $websetId, ?ItemPageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        return Pagination::all(
            fn(?RequestOptions $request): Page => $this->list($websetId, $page, $request),
            $page,
            $options,
        );
    }

    /**
     * Collect all matching records in memory.
     * @return list<Item>
     */
    public function getAll(string $websetId, ?ItemPageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($websetId, $page, $options), preserve_keys: false);
    }

    public function get(string $websetId, string $id, ?RequestOptions $options = null): Item
    {
        return Item::fromWire($this->api->json(
            'GET',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/items/' . rawurlencode($id),
            options: $options,
        ));
    }

    public function delete(string $websetId, string $id, ?RequestOptions $options = null): Item
    {
        return Item::fromWire($this->api->json(
            'DELETE',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/items/' . rawurlencode($id),
            options: $options,
        ));
    }
}

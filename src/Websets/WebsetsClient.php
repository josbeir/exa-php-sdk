<?php

declare(strict_types=1);

namespace Exa\Websets;

use Closure;
use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Internal\Poller;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Exa\Websets\Enrichments\EnrichmentsClient;
use Exa\Websets\Events\EventsClient;
use Exa\Websets\Imports\ImportsClient;
use Exa\Websets\Items\ItemsClient;
use Exa\Websets\Monitors\MonitorsClient;
use Exa\Websets\Searches\SearchesClient;
use Exa\Websets\Webhooks\WebhooksClient;
use Generator;

/**
 * Build and maintain collections of entities with Websets.
 */
class WebsetsClient
{
    /**
     * Manage Webset searches.
     */
    public readonly SearchesClient $searches;

    /**
     * Manage Webset items.
     */
    public readonly ItemsClient $items;

    /**
     * Manage Webset enrichments.
     */
    public readonly EnrichmentsClient $enrichments;

    /**
     * Manage Webset imports.
     */
    public readonly ImportsClient $imports;

    /**
     * Manage Webset monitors.
     */
    public readonly MonitorsClient $monitors;

    /**
     * Manage Webset events.
     */
    public readonly EventsClient $events;

    /**
     * Manage Webset webhooks.
     */
    public readonly WebhooksClient $webhooks;

    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
        private readonly Poller $poller,
    ) {
        $this->searches = new SearchesClient($api);
        $this->items = new ItemsClient($api);
        $this->enrichments = new EnrichmentsClient($api);
        $this->imports = new ImportsClient($api, $poller);
        $this->monitors = new MonitorsClient($api);
        $this->events = new EventsClient($api);
        $this->webhooks = new WebhooksClient($api);
    }

    public function create(CreateWebset $params, ?RequestOptions $options = null): Webset
    {
        return Webset::fromWire($this->api->json('POST', '/websets/v0/websets', $params->jsonSerialize(), $options));
    }

    public function preview(PreviewWebset $params, ?bool $search = null, ?RequestOptions $options = null): Preview
    {
        return Preview::fromWire($this->api->json(
            'POST',
            '/websets/v0/websets/preview',
            $params->jsonSerialize(),
            $options,
            query: ['search' => $search],
        ));
    }

    /**
     * @param list<'items'> $expand Include items with the Webset.
     */
    public function get(string $id, array $expand = [], ?RequestOptions $options = null): Webset
    {
        return Webset::fromWire($this->api->json(
            'GET',
            '/websets/v0/websets/' . rawurlencode($id),
            options: $options,
            query: ['expand' => $expand],
        ));
    }

    /**
     * Read one page.
     * @return Page<Webset>
     */
    public function list(?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json('GET', '/websets/v0/websets', options: $options, query: $page?->query() ?? []),
            Webset::fromWire(...),
        );
    }

    /**
     * Fetch pages lazily as results are consumed.
     * @return Generator<int, Webset>
     */
    public function listAll(?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        return Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /**
     * Collect all matching records in memory.
     * @return list<Webset>
     */
    public function getAll(?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }

    public function update(string $id, UpdateWebset $params, ?RequestOptions $options = null): Webset
    {
        return Webset::fromWire($this->api->json(
            'POST',
            '/websets/v0/websets/' . rawurlencode($id),
            $params->jsonSerialize(),
            $options,
        ));
    }

    public function delete(string $id, ?RequestOptions $options = null): Webset
    {
        return Webset::fromWire($this->api->json(
            'DELETE',
            '/websets/v0/websets/' . rawurlencode($id),
            options: $options,
        ));
    }

    public function cancel(string $id, ?RequestOptions $options = null): Webset
    {
        return Webset::fromWire($this->api->json(
            'POST',
            '/websets/v0/websets/' . rawurlencode($id) . '/cancel',
            options: $options,
        ));
    }

    /**
     * Poll until the status is idle. The callback receives every observed status.
     * @param (Closure(string): void)|null $onPoll
     */
    public function waitUntilIdle(
        string $id,
        int $intervalMs = 1000,
        ?int $timeoutMs = null,
        ?Closure $onPoll = null,
        ?RequestOptions $options = null,
    ): Webset {
        return $this->poller->poll(
            fn(?RequestOptions $request): Webset => $this->get($id, options: $request),
            static function (Webset $result) use ($onPoll): bool {
                if ($onPoll instanceof Closure) {
                    $onPoll($result->status);
                }

                return $result->status === 'idle';
            },
            $intervalMs,
            $timeoutMs,
            $options,
        );
    }
}

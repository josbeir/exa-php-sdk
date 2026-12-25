<?php

declare(strict_types=1);

namespace Exa\Websets\Webhooks;

use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;

/**
 * Manage subscriptions and inspect delivery attempts.
 */
class WebhooksClient
{
    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    public function create(CreateWebhook $params, ?RequestOptions $options = null): Webhook
    {
        return Webhook::fromWire($this->api->json('POST', '/websets/v0/webhooks', $params->jsonSerialize(), $options));
    }

    public function get(string $id, ?RequestOptions $options = null): Webhook
    {
        return Webhook::fromWire($this->api->json(
            'GET',
            '/websets/v0/webhooks/' . rawurlencode($id),
            options: $options,
        ));
    }

    /**
     * Read one page.
     * @return Page<Webhook>
     */
    public function list(?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json('GET', '/websets/v0/webhooks', options: $options, query: $page?->query() ?? []),
            Webhook::fromWire(...),
        );
    }

    /**
     * Fetch pages lazily as results are consumed.
     * @return Generator<int, Webhook>
     */
    public function listAll(?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        return Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /**
     * Collect all matching records in memory.
     * @return list<Webhook>
     */
    public function getAll(?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }

    public function update(string $id, UpdateWebhook $params, ?RequestOptions $options = null): Webhook
    {
        return Webhook::fromWire($this->api->json(
            'PATCH',
            '/websets/v0/webhooks/' . rawurlencode($id),
            $params->jsonSerialize(),
            $options,
        ));
    }

    public function delete(string $id, ?RequestOptions $options = null): Webhook
    {
        return Webhook::fromWire($this->api->json(
            'DELETE',
            '/websets/v0/webhooks/' . rawurlencode($id),
            options: $options,
        ));
    }

    /**
     * Read one page.
     * @return Page<WebhookAttempt>
     */
    public function listAttempts(string $id, ?AttemptPageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json(
                'GET',
                '/websets/v0/webhooks/' . rawurlencode($id) . '/attempts',
                options: $options,
                query: $page?->filters() ?? [],
            ),
            WebhookAttempt::fromWire(...),
        );
    }

    /**
     * Fetch pages lazily as results are consumed.
     * @return Generator<int, WebhookAttempt>
     */
    public function listAllAttempts(
        string $id,
        ?AttemptPageOptions $page = null,
        ?RequestOptions $options = null,
    ): Generator {
        return Pagination::all(
            fn(?RequestOptions $request): Page => $this->listAttempts($id, $page, $request),
            $page,
            $options,
        );
    }

    /**
     * Collect all matching records in memory.
     * @return list<WebhookAttempt>
     */
    public function getAllAttempts(string $id, ?AttemptPageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAllAttempts($id, $page, $options), preserve_keys: false);
    }
}

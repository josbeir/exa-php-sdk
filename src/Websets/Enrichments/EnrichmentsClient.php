<?php

declare(strict_types=1);

namespace Exa\Websets\Enrichments;

use Exa\Internal\Api;
use Exa\Transport\RequestOptions;

/**
 * Manage enrichments within a Webset.
 */
class EnrichmentsClient
{
    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    public function create(string $websetId, CreateEnrichment $params, ?RequestOptions $options = null): Enrichment
    {
        return Enrichment::fromWire($this->api->json(
            'POST',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/enrichments',
            $params->jsonSerialize(),
            $options,
        ));
    }

    public function get(string $websetId, string $id, ?RequestOptions $options = null): Enrichment
    {
        return Enrichment::fromWire($this->api->json(
            'GET',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/enrichments/' . rawurlencode($id),
            options: $options,
        ));
    }

    public function update(
        string $websetId,
        string $id,
        UpdateEnrichment $params,
        ?RequestOptions $options = null,
    ): void {
        $this->api->json(
            'PATCH',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/enrichments/' . rawurlencode($id),
            $params->jsonSerialize(),
            $options,
        );
    }

    public function delete(string $websetId, string $id, ?RequestOptions $options = null): Enrichment
    {
        return Enrichment::fromWire($this->api->json(
            'DELETE',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/enrichments/' . rawurlencode($id),
            options: $options,
        ));
    }

    public function cancel(string $websetId, string $id, ?RequestOptions $options = null): Enrichment
    {
        return Enrichment::fromWire($this->api->json(
            'POST',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/enrichments/' . rawurlencode($id) . '/cancel',
            options: $options,
        ));
    }
}

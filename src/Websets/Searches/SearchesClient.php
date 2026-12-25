<?php

declare(strict_types=1);

namespace Exa\Websets\Searches;

use Exa\Internal\Api;
use Exa\Transport\RequestOptions;
use InvalidArgumentException;

/**
 * Manage searches within a Webset.
 */
class SearchesClient
{
    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
    ) {}

    public function create(string $websetId, CreateSearch $params, ?RequestOptions $options = null): Search
    {
        if (!$params->behavior instanceof Behavior) {
            throw new InvalidArgumentException('A separate search requires append or override behavior.');
        }
        return Search::fromWire($this->api->json(
            'POST',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/searches',
            $params->jsonSerialize(),
            $options,
        ));
    }

    public function get(string $websetId, string $id, ?RequestOptions $options = null): Search
    {
        return Search::fromWire($this->api->json(
            'GET',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/searches/' . rawurlencode($id),
            options: $options,
        ));
    }

    public function cancel(string $websetId, string $id, ?RequestOptions $options = null): Search
    {
        return Search::fromWire($this->api->json(
            'POST',
            '/websets/v0/websets/' . rawurlencode($websetId) . '/searches/' . rawurlencode($id) . '/cancel',
            options: $options,
        ));
    }
}

<?php

declare(strict_types=1);

namespace Exa\Websets\Imports;

use Closure;
use Exa\Exception\ExaException;
use Exa\Exception\ProtocolException;
use Exa\Internal\Api;
use Exa\Internal\Pagination;
use Exa\Internal\Poller;
use Exa\Page;
use Exa\PageOptions;
use Exa\Transport\RequestOptions;
use Generator;
use SensitiveParameter;

/**
 * Register, upload and monitor CSV imports.
 */
class ImportsClient
{
    /**
     * @internal
     */
    public function __construct(
        private readonly Api $api,
        private readonly Poller $poller,
    ) {}

    /**
     * Register an import. With CSV bytes, upload them and return the original registration.
     */
    public function create(
        CreateImport $params,
        #[SensitiveParameter]
        ?string $csv = null,
        ?RequestOptions $options = null,
    ): Import {
        $options?->cancellation?->throwIfCancelled();
        $import = Import::fromWire($this->api->json(
            'POST',
            '/websets/v0/imports',
            $params->registration($csv),
            $options,
        ));
        if ($csv !== null) {
            $this->api->uploadCsv(
                $import->uploadUrl ?? throw new ProtocolException('Missing CSV upload URL.'),
                $csv,
                $options,
            );
        }
        return $import;
    }

    public function get(string $id, ?RequestOptions $options = null): Import
    {
        return Import::fromWire($this->api->json('GET', '/websets/v0/imports/' . rawurlencode($id), options: $options));
    }

    /**
     * Read one page.
     * @return Page<Import>
     */
    public function list(?PageOptions $page = null, ?RequestOptions $options = null): Page
    {
        return Pagination::page(
            $this->api->json('GET', '/websets/v0/imports', options: $options, query: $page?->query() ?? []),
            Import::fromWire(...),
        );
    }

    /**
     * Fetch pages lazily as results are consumed.
     * @return Generator<int, Import>
     */
    public function listAll(?PageOptions $page = null, ?RequestOptions $options = null): Generator
    {
        return Pagination::all(fn(?RequestOptions $request): Page => $this->list($page, $request), $page, $options);
    }

    /**
     * Collect all matching records in memory.
     * @return list<Import>
     */
    public function getAll(?PageOptions $page = null, ?RequestOptions $options = null): array
    {
        return iterator_to_array($this->listAll($page, $options), preserve_keys: false);
    }

    public function update(string $id, UpdateImport $params, ?RequestOptions $options = null): Import
    {
        return Import::fromWire($this->api->json(
            'PATCH',
            '/websets/v0/imports/' . rawurlencode($id),
            $params->jsonSerialize(),
            $options,
        ));
    }

    public function delete(string $id, ?RequestOptions $options = null): Import
    {
        return Import::fromWire($this->api->json(
            'DELETE',
            '/websets/v0/imports/' . rawurlencode($id),
            options: $options,
        ));
    }

    /**
     * Poll until the status is completed. The callback receives every observed status.
     * @param (Closure(string): void)|null $onPoll
     */
    public function waitUntilCompleted(
        string $id,
        int $intervalMs = 2000,
        int $timeoutMs = 1_800_000,
        ?Closure $onPoll = null,
        ?RequestOptions $options = null,
    ): Import {
        return $this->poller->poll(
            fn(?RequestOptions $request): Import => $this->get($id, options: $request),
            static function (Import $result) use ($onPoll): bool {
                if ($onPoll instanceof Closure) {
                    $onPoll($result->status);
                }
                if ($result->status === 'failed' || $result->status === 'canceled') {
                    throw new ExaException(
                        'Import '
                        . $result->id
                        . ' '
                        . $result->status
                        . ': '
                        . ($result->failedMessage ?? 'No further details.'),
                        errorCode: $result->failedReason,
                    );
                }
                return $result->status === 'completed';
            },
            $intervalMs,
            $timeoutMs,
            $options,
        );
    }
}

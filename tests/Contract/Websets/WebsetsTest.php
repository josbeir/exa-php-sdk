<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Websets;

use Exa\ClientOptions;
use Exa\Exa;
use Exa\PageOptions;
use Exa\Tests\Support\QueueClient;
use Exa\Transport\RequestOptions;
use Exa\Websets\CreateWebset;
use Exa\Websets\Enrichments\CreateEnrichment;
use Exa\Websets\Enrichments\Format;
use Exa\Websets\Enrichments\Option;
use Exa\Websets\Entity;
use Exa\Websets\EntityType;
use Exa\Websets\PreviewWebset;
use Exa\Websets\Searches\CreateSearch;
use Exa\Websets\Searches\Criterion;
use Exa\Websets\Searches\Relationship;
use Exa\Websets\Searches\Scope;
use Exa\Websets\Source;
use Exa\Websets\SourceType;
use Exa\Websets\UpdateWebset;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class WebsetsTest extends TestCase
{
    private const string SET = '{"id":"set","status":"idle"}';

    public function testPreviewAndCreate(): void
    {
        $http = new QueueClient()
            ->enqueue('{"search":{},"enrichments":[],"items":[]}')
            ->enqueue(self::SET);
        $sets = new Exa('key', new ClientOptions(httpClient: $http))->websets;
        $entity = new Entity(EntityType::Custom, 'Startups');
        $preview = $sets->preview(new PreviewWebset('Belgium', 3, $entity), search: false);
        self::assertSame([], $preview->items);
        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/websets/v0/websets/preview?search=false', $http->last()->getRequestTarget());
        self::assertJsonStringEqualsJsonString(
            '{"search":{"query":"Belgium","count":3,"entity":{"type":"custom","description":"Startups"}}}',
            (string) $http->last()->getBody(),
        );
        $sets->create(
            new CreateWebset(
                search: new CreateSearch(
                    'Belgium',
                    3,
                    $entity,
                    [new Criterion('B2B')],
                    recall: false,
                    scope: [new Scope('a', SourceType::Webset, new Relationship('founders', 1))],
                ),
                enrichments: [new CreateEnrichment('Type', Format::Options, [new Option('SaaS')])],
                import: [new Source('i', SourceType::Import)],
                metadata: new stdClass(),
            ),
            new RequestOptions(headers: ['x-exa-websets-priority' => 'high']),
        );
        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/websets/v0/websets', $http->last()->getRequestTarget());
        self::assertSame('high', $http->last()->getHeaderLine('x-exa-websets-priority'));
        self::assertJsonStringEqualsJsonString(
            '{"search":{"query":"Belgium","count":3,"entity":{"type":"custom","description":"Startups"},"criteria":[{"description":"B2B"}],"recall":false,"scope":[{"id":"a","source":"webset","relationship":{"definition":"founders","limit":1}}]},"enrichments":[{"description":"Type","format":"options","options":[{"label":"SaaS"}]}],"import":[{"id":"i","source":"import"}],"metadata":{}}',
            (string) $http->last()->getBody(),
        );
    }

    public function testExpandedResourcesAndUnknownFields(): void
    {
        $json = (string) file_get_contents(__DIR__ . '/../../Fixture/Websets/expanded.json');
        $http = new QueueClient()->enqueue($json);
        $set = new Exa('key', new ClientOptions(httpClient: $http))->websets->get('a/b', ['items']);
        self::assertSame('GET', $http->last()->getMethod());
        self::assertSame('/websets/v0/websets/a%2Fb?expand=items', $http->last()->getRequestTarget());
        self::assertSame(1.5, $set->searches[0]->costDollars->total ?? null);
        self::assertSame('Example', $set->items[0]->properties->person->company->name ?? null);
        self::assertSame('Belgium', $set->items[0]->enrichments[0]->result[0] ?? null);
        self::assertSame('completed', $set->monitors[0]->lastRun->status ?? null);
        self::assertJsonStringEqualsJsonString($json, json_encode($set, JSON_THROW_ON_ERROR));
    }

    public function testChangesAndPolling(): void
    {
        $http = new QueueClient()
            ->enqueue(self::SET)
            ->enqueue(self::SET)
            ->enqueue('{"id":"set","status":"running"}')
            ->enqueue(self::SET)
            ->enqueue(self::SET)
            ->enqueue(self::SET);
        $sets = new Exa('key', new ClientOptions(httpClient: $http))->websets;
        $sets->update('set', new UpdateWebset());
        self::assertSame('{}', (string) $http->last()->getBody());
        $sets->update('set', new UpdateWebset(null));
        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/websets/v0/websets/set', $http->last()->getRequestTarget());
        self::assertSame('{"metadata":null}', (string) $http->last()->getBody());
        $statuses = [];
        $sets->waitUntilIdle('set', intervalMs: 1, onPoll: static function (string $status) use (&$statuses): void {
            $statuses[] = $status;
        });
        self::assertSame(['running', 'idle'], $statuses);
        $sets->cancel('set');
        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/websets/v0/websets/set/cancel', $http->last()->getRequestTarget());
        $sets->delete('set');
        self::assertSame('DELETE', $http->last()->getMethod());
        self::assertSame('/websets/v0/websets/set', $http->last()->getRequestTarget());
    }

    public function testPagination(): void
    {
        $http = new QueueClient()
            ->enqueue('{"data":[],"hasMore":true,"nextCursor":"b"}')
            ->enqueue('{"data":[{"id":"set","status":"idle"}],"hasMore":false}');
        $sets = new Exa('key', new ClientOptions(httpClient: $http))->websets;
        self::assertSame('set', $sets->getAll(new PageOptions('a', 1))[0]->id ?? null);
        self::assertSame('/websets/v0/websets?cursor=b&limit=1', $http->last()->getRequestTarget());
    }

    public function testCustomEntityRequiresDescription(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Entity(EntityType::Custom);
    }

    public function testSearchMetadataBelongsOnSeparateSearches(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CreateWebset(new CreateSearch('q', 1, metadata: new stdClass()));
    }

    /**
     * @return list<array{int, int|null}>
     */
    public static function invalidPollingSettings(): array
    {
        return [[0, null], [-1, 100], [100, 0], [100, -1]];
    }

    #[DataProvider('invalidPollingSettings')]
    public function testInvalidPollingSettingsFailBeforeFetching(int $intervalMs, ?int $timeoutMs): void
    {
        $sets = new Exa('key', new ClientOptions(httpClient: new QueueClient()))->websets;
        $this->expectException(InvalidArgumentException::class);
        $sets->waitUntilIdle('set', intervalMs: $intervalMs, timeoutMs: $timeoutMs);
    }
}

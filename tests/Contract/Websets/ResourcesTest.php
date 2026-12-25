<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Websets;

use Exa\ClientOptions;
use Exa\Exa;
use Exa\Exception\ProtocolException;
use Exa\Tests\Support\QueueClient;
use Exa\Transport\RequestOptions;
use Exa\Websets\Enrichments\CreateEnrichment;
use Exa\Websets\Enrichments\Format;
use Exa\Websets\Enrichments\UpdateEnrichment;
use Exa\Websets\Items\ItemPageOptions;
use Exa\Websets\Searches\Behavior;
use Exa\Websets\Searches\CreateSearch;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ResourcesTest extends TestCase
{
    private const string RESOURCE = '{"id":"a","status":"pending"}';

    public function testSearchLifecycle(): void
    {
        $http = new QueueClient()
            ->enqueue(self::RESOURCE)
            ->enqueue(self::RESOURCE)
            ->enqueue(self::RESOURCE);
        $searches = new Exa('key', new ClientOptions(httpClient: $http))->websets->searches;
        $searches->create(
            'set',
            new CreateSearch('founders', 2, behavior: Behavior::Append),
            new RequestOptions(headers: ['x-exa-websets-priority' => 'low']),
        );
        self::assertSame('low', $http->last()->getHeaderLine('x-exa-websets-priority'));
        self::assertSame('append', $http->json()->behavior ?? null);
        self::assertSame('POST /websets/v0/websets/set/searches', $this->target($http));
        $searches->get('set', 'a');
        self::assertSame('GET /websets/v0/websets/set/searches/a', $this->target($http));
        $searches->cancel('set', 'a');
        self::assertSame('POST /websets/v0/websets/set/searches/a/cancel', $this->target($http));
        $this->expectException(InvalidArgumentException::class);
        $searches->create('set', new CreateSearch('founders', 1));
    }

    public function testSearchDetailsAndMissingOptionalFields(): void
    {
        $http = new QueueClient()
            ->enqueue(self::RESOURCE)
            ->enqueue('{
            "id":"a","status":"completed","count":10,"maxPeoplePerCompany":2,
            "criteria":[{"description":"Founder"}],
            "scope":[{"id":"partners","source":"webset"}],
            "exclude":[{"id":"customers","source":"import"}],
            "costDollars":{"search":0,"total":0.25}
        }');
        $searches = new Exa('key', new ClientOptions(httpClient: $http))->websets->searches;
        $pending = $searches->get('set', 'a');
        self::assertNull($pending->costDollars);
        self::assertNull($pending->maxPeoplePerCompany);
        self::assertSame([], $pending->scope);
        self::assertSame([], $pending->exclude);
        self::assertSame([], $pending->criteria);

        $completed = $searches->get('set', 'a');
        self::assertSame(10, $completed->count);
        self::assertSame(2, $completed->maxPeoplePerCompany);
        self::assertSame('Founder', $completed->criteria[0]->description ?? null);
        self::assertSame('partners', $completed->scope[0]->id ?? null);
        self::assertSame('customers', $completed->exclude[0]->id ?? null);
        self::assertSame(0.0, $completed->costDollars?->search);
        self::assertSame(0.25, $completed->costDollars->total);
    }

    public function testItemFiltersSurvivePagination(): void
    {
        $http = new QueueClient()
            ->enqueue('{"data":[{"id":"a"}],"hasMore":true,"nextCursor":"b"}')
            ->enqueue('{"data":[{"id":"b"}],"hasMore":false}')
            ->enqueue(self::RESOURCE)
            ->enqueue(self::RESOURCE);
        $items = new Exa('key', new ClientOptions(httpClient: $http))->websets->items;
        $all = $items->getAll(
            'set',
            new ItemPageOptions(sourceId: 's'),
            new RequestOptions(query: ['cursor' => 'start']),
        );
        self::assertCount(2, $all);
        self::assertSame('GET /websets/v0/websets/set/items?cursor=b&sourceId=s', $this->target($http));
        $items->get('set', 'a/b');
        self::assertSame('GET /websets/v0/websets/set/items/a%2Fb', $this->target($http));
        $items->delete('set', 'a');
        self::assertSame('DELETE /websets/v0/websets/set/items/a', $this->target($http));
    }

    public function testRepeatedCursorStopsIteration(): void
    {
        $http = new QueueClient()->enqueue('{"data":[],"hasMore":true,"nextCursor":"same"}');
        $items = new Exa('key', new ClientOptions(httpClient: $http))->websets->items;
        $iterator = $items->listAll('set', new ItemPageOptions('same'));
        self::assertSame([], $http->requests);
        $this->expectException(ProtocolException::class);
        $iterator->rewind();
    }

    public function testEnrichmentLifecycle(): void
    {
        $http = new QueueClient()
            ->enqueue(self::RESOURCE)
            ->enqueue(self::RESOURCE)
            ->enqueue('', 204)
            ->enqueue(self::RESOURCE)
            ->enqueue(self::RESOURCE);
        $client = new Exa('key', new ClientOptions(httpClient: $http))->websets->enrichments;
        $client->create('set', new CreateEnrichment('Contact', Format::Email));
        self::assertSame('POST /websets/v0/websets/set/enrichments', $this->target($http));
        self::assertSame('email', $http->json()->format ?? null);
        $client->get('set', 'a');
        self::assertSame('GET /websets/v0/websets/set/enrichments/a', $this->target($http));
        $client->update('set', 'a', new UpdateEnrichment(options: [], metadata: null));
        self::assertSame('PATCH /websets/v0/websets/set/enrichments/a', $this->target($http));
        self::assertEquals((object) ['metadata' => null, 'options' => []], $http->json());
        $client->cancel('set', 'a');
        self::assertSame('POST /websets/v0/websets/set/enrichments/a/cancel', $this->target($http));
        $client->delete('set', 'a');
        self::assertSame('DELETE /websets/v0/websets/set/enrichments/a', $this->target($http));
    }

    private function target(QueueClient $http): string
    {
        return $http->last()->getMethod() . ' ' . $http->last()->getRequestTarget();
    }
}

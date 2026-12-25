<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Websets;

use Exa\ClientOptions;
use Exa\Exa;
use Exa\Tests\Support\QueueClient;
use Exa\Websets\Events\EventPageOptions;
use Exa\Websets\Events\EventType;
use Exa\Websets\Imports\Import;
use Exa\Websets\Items\Item;
use Exa\Websets\Monitors\Monitor;
use Exa\Websets\Monitors\MonitorRun;
use Exa\Websets\Searches\Search;
use Exa\Websets\Webhooks\AttemptPageOptions;
use Exa\Websets\Webhooks\CreateWebhook;
use Exa\Websets\Webhooks\UpdateWebhook;
use Exa\Websets\Webset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class EventsTest extends TestCase
{
    private const string HOOK = '{"id":"h","status":"active","events":["webset.idle"],"secret":"test-only"}';

    /**
     * @return list<array{string,class-string}>
     */
    public static function resources(): array
    {
        return [
            ['webset.created',          Webset::class],
            ['webset.search.completed', Search::class],
            ['webset.item.enriched',    Item::class],
            ['import.created',          Import::class],
            ['monitor.updated',         Monitor::class],
            ['monitor.run.completed',   MonitorRun::class],
            ['webset.export.completed', stdClass::class],
            ['new.event',               stdClass::class],
        ];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('resources')]
    public function testEventSnapshots(string $type, string $class): void
    {
        $raw = (object) [
            'id' => 'e',
            'type' => $type,
            'data' => (object) ['id' => 'a', 'status' => 'completed', 'extra' => true],
        ];
        $http = new QueueClient()->enqueue($raw);
        $event = new Exa('key', new ClientOptions(httpClient: $http))->websets->events->get('a/b');
        self::assertSame('GET', $http->last()->getMethod());
        self::assertSame('/websets/v0/events/a%2Fb', $http->last()->getRequestTarget());
        self::assertInstanceOf($class, $event->data);
        self::assertEquals($raw, $event->jsonSerialize());
    }

    public function testEventTypesAreRepeated(): void
    {
        $http = new QueueClient()->enqueue(
            '{"data":[{"id":"e","type":"webset.idle","data":{"id":"a","status":"idle"}}],"hasMore":false}',
        );
        $client = new Exa('key', new ClientOptions(httpClient: $http))->websets->events;
        $events = $client->getAll(new EventPageOptions(limit: 10, types: [
            EventType::WebsetCreated,
            EventType::WebsetIdle,
        ]));
        self::assertSame('webset.idle', $events[0]->type ?? null);
        self::assertSame(
            '/websets/v0/events?limit=10&types=webset.created&types=webset.idle',
            $http->last()->getRequestTarget(),
        );
    }

    public function testSubscriptions(): void
    {
        $http = new QueueClient()
            ->enqueue(self::HOOK)
            ->enqueue(self::HOOK)
            ->enqueue('{"data":[' . self::HOOK . '],"hasMore":false}')
            ->enqueue(self::HOOK)
            ->enqueue(self::HOOK);
        $hooks = new Exa('key', new ClientOptions(httpClient: $http))->websets->webhooks;
        $hook = $hooks->create(new CreateWebhook('https://example.test/events', [EventType::WebsetIdle]));
        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/websets/v0/webhooks', $http->last()->getRequestTarget());
        self::assertSame(['webset.idle'], $http->json()->events ?? null);
        self::assertSame('test-only', $hook->secret);
        $hooks->get('h');
        self::assertSame('GET', $http->last()->getMethod());
        self::assertSame('/websets/v0/webhooks/h', $http->last()->getRequestTarget());
        self::assertCount(1, $hooks->getAll());
        self::assertSame('/websets/v0/webhooks', $http->last()->getRequestTarget());
        $hooks->update('h', new UpdateWebhook(events: [EventType::MonitorRunCreated]));
        self::assertSame('PATCH', $http->last()->getMethod());
        self::assertSame('/websets/v0/webhooks/h', $http->last()->getRequestTarget());
        self::assertEquals((object) ['events' => ['monitor.run.created']], $http->json());
        $hooks->delete('h');
        self::assertSame('DELETE', $http->last()->getMethod());
        self::assertSame('/websets/v0/webhooks/h', $http->last()->getRequestTarget());
    }

    public function testFailedAttemptsKeepFiltersAcrossPages(): void
    {
        $http = new QueueClient()
            ->enqueue('{"data":[],"hasMore":true,"nextCursor":"b"}')
            ->enqueue(
                '{"data":[{"id":"a","successful":false,"responseStatusCode":503,"responseHeaders":{},"attempt":2}],"hasMore":false}',
            );
        $hooks = new Exa('key', new ClientOptions(httpClient: $http))->websets->webhooks;
        $attempts = $hooks->getAllAttempts(
            'h',
            new AttemptPageOptions(eventType: EventType::WebsetIdle, successful: false),
        );
        self::assertSame('GET', $http->last()->getMethod());
        self::assertSame(
            '/websets/v0/webhooks/h/attempts?cursor=b&eventType=webset.idle&successful=false',
            $http->last()->getRequestTarget(),
        );
        self::assertSame(503, $attempts[0]->responseStatusCode ?? null);
        self::assertSame(false, $attempts[0]->successful ?? null);
    }

    public function testDeliveryAttemptsDistinguishPendingAndSuccessfulDeliveries(): void
    {
        $http = new QueueClient()->enqueue('{"data":[
            {"id":"pending","attempt":null,"successful":null,"responseStatusCode":null},
            {
                "id":"sent","webhookId":"h","eventId":"e","eventType":"webset.idle",
                "url":"https://example.test/events","attemptedAt":"2026-01-01T10:00:00Z",
                "attempt":1,"successful":true,"responseStatusCode":204,
                "responseBody":null,"responseHeaders":{"requestId":"delivery-1"}
            }
        ],"hasMore":false}');
        $hooks = new Exa('key', new ClientOptions(httpClient: $http))->websets->webhooks;
        $attempts = $hooks->listAttempts('h')->data;
        self::assertCount(2, $attempts);
        self::assertNull($attempts[0]->attempt);
        self::assertNull($attempts[0]->successful);
        self::assertNull($attempts[0]->responseStatusCode);
        self::assertSame('e', $attempts[1]->eventId);
        self::assertSame('webset.idle', $attempts[1]->eventType);
        self::assertSame('delivery-1', $attempts[1]->responseHeaders->requestId ?? null);
        self::assertSame(1, $attempts[1]->attempt);
        self::assertTrue($attempts[1]->successful);
        self::assertSame(204, $attempts[1]->responseStatusCode);
    }
}

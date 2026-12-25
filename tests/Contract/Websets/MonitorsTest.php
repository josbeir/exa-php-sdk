<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Websets;

use Exa\ClientOptions;
use Exa\Exa;
use Exa\PageOptions;
use Exa\Tests\Support\QueueClient;
use Exa\Websets\Entity;
use Exa\Websets\EntityType;
use Exa\Websets\Monitors\Cadence;
use Exa\Websets\Monitors\CreateMonitor;
use Exa\Websets\Monitors\MonitorPageOptions;
use Exa\Websets\Monitors\MonitorStatus;
use Exa\Websets\Monitors\SearchBehavior;
use Exa\Websets\Monitors\UpdateMonitor;
use Exa\Websets\Searches\Behavior;
use Exa\Websets\Searches\Criterion;
use PHPUnit\Framework\TestCase;

final class MonitorsTest extends TestCase
{
    private const string MONITOR = '{"id":"m","websetId":"set","status":"enabled","lastRun":{"id":"r","status":"completed","type":"search"}}';

    public function testScheduleFilterAndDisable(): void
    {
        $http = new QueueClient()
            ->enqueue(self::MONITOR)
            ->enqueue(self::MONITOR)
            ->enqueue('{"data":[' . self::MONITOR . '],"hasMore":false}')
            ->enqueue(self::MONITOR)
            ->enqueue(self::MONITOR);
        $monitors = new Exa('key', new ClientOptions(httpClient: $http))->websets->monitors;
        $created = $monitors->create(
            new CreateMonitor(
                'set',
                new Cadence('0 9 * * 1', 'Europe/Brussels'),
                new SearchBehavior(
                    Behavior::Append,
                    5,
                    'founders',
                    [new Criterion('B2B')],
                    new Entity(EntityType::Person),
                ),
            ),
        );
        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/websets/v0/monitors', $http->last()->getRequestTarget());
        self::assertJsonStringEqualsJsonString(
            '{"websetId":"set","cadence":{"cron":"0 9 * * 1","timezone":"Europe/Brussels"},"behavior":{"type":"search","config":{"behavior":"append","count":5,"query":"founders","criteria":[{"description":"B2B"}],"entity":{"type":"person"}}}}',
            (string) $http->last()->getBody(),
        );
        self::assertSame('search', $created->lastRun?->type);
        $monitors->get('m');
        self::assertSame('GET', $http->last()->getMethod());
        self::assertSame('/websets/v0/monitors/m', $http->last()->getRequestTarget());
        self::assertCount(1, $monitors->getAll(new MonitorPageOptions(limit: 2, websetId: 'set')));
        self::assertSame('/websets/v0/monitors?limit=2&websetId=set', $http->last()->getRequestTarget());
        $monitors->update('m', new UpdateMonitor(status: MonitorStatus::Disabled));
        self::assertSame('PATCH', $http->last()->getMethod());
        self::assertSame('/websets/v0/monitors/m', $http->last()->getRequestTarget());
        self::assertEquals((object) ['status' => 'disabled'], $http->json());
        $monitors->delete('m');
        self::assertSame('DELETE', $http->last()->getMethod());
        self::assertSame('/websets/v0/monitors/m', $http->last()->getRequestTarget());
    }

    public function testMonitorRuns(): void
    {
        $http = new QueueClient()
            ->enqueue('{"data":[{"id":"r","status":"running"}],"hasMore":true,"nextCursor":"b"}')
            ->enqueue('{"id":"r","status":"failed","failedReason":"Limit"}');
        $runs = new Exa('key', new ClientOptions(httpClient: $http))->websets->monitors->runs;
        $page = $runs->list('m', new PageOptions('a', 1));
        self::assertSame('/websets/v0/monitors/m/runs?cursor=a&limit=1', $http->last()->getRequestTarget());
        self::assertSame('b', $page->nextCursor);
        self::assertSame('Limit', $runs->get('m', 'r')->failedReason);
        self::assertSame('GET', $http->last()->getMethod());
        self::assertSame('/websets/v0/monitors/m/runs/r', $http->last()->getRequestTarget());
    }
}

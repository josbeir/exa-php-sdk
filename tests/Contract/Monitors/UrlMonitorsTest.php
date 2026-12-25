<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Monitors;

use Exa\ClientOptions;
use Exa\Exa;
use Exa\Monitors\CreateUrlMonitor;
use Exa\Monitors\MonitorListType;
use Exa\Monitors\MonitorPageOptions;
use Exa\Monitors\UpdateUrlMonitor;
use Exa\Monitors\UrlRunOptions;
use Exa\Monitors\Webhook;
use Exa\Tests\Support\QueueClient;
use Exa\Transport\RequestOptions;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class UrlMonitorsTest extends TestCase
{
    public function testCreateAndUpdateUseTheMonitorEndpoint(): void
    {
        $response = $this->fixture('url-monitor');
        $http = new QueueClient()
            ->enqueue($response)
            ->enqueue($response)
            ->enqueue($response);
        $monitors = new Exa('key', new ClientOptions(httpClient: $http))->monitors;
        $webhook = new Webhook('https://example.test/hook');
        $url = 'https://example.test/pricing';
        $created = $monitors->createUrl(new CreateUrlMonitor(
            webhook: $webhook,
            url: $url,
            instructions: 'Report price changes.',
        ));

        self::assertSame('POST', $http->last()->getMethod());
        self::assertSame('/monitors', $http->last()->getUri()->getPath());
        self::assertEquals(
            (object) [
                'type' => 'url',
                'url' => $url,
                'instructions' => 'Report price changes.',
                'webhook' => (object) ['url' => 'https://example.test/hook'],
            ],
            $http->json(),
        );
        self::assertSame('url', $created->type);
        self::assertSame($url, $created->url);
        self::assertSame('Report price changes.', $created->instructions);
        self::assertSame('object', $created->outputSchema->type ?? null);
        self::assertSame('fixture-secret', $created->webhookSecret);

        $monitors->createUrl(new CreateUrlMonitor(webhook: $webhook, urls: [$url]));
        self::assertEquals(
            (object) [
                'type' => 'url',
                'urls' => [$url],
                'webhook' => (object) ['url' => 'https://example.test/hook'],
            ],
            $http->json(),
        );

        $monitors->updateUrl(
            $created->id,
            new UpdateUrlMonitor(
                urls: [$url],
                instructions: null,
                webhook: (object) ['events' => ['monitor.run.completed']],
            ),
        );
        self::assertSame('PATCH', $http->last()->getMethod());
        self::assertSame('/monitors/monitor%2Furl', $http->last()->getUri()->getPath());
        self::assertEquals(
            (object) [
                'urls' => [$url],
                'instructions' => null,
                'webhook' => (object) ['events' => ['monitor.run.completed']],
            ],
            $http->json(),
        );
    }

    public function testListingMonitorsKeepsTheTypeAndStatusAcrossPages(): void
    {
        $http = new QueueClient()
            ->enqueue($this->fixture('mixed-page'))
            ->enqueue($this->fixture('url-monitor-page'))
            ->enqueue($this->fixture('url-monitor-page'));
        $monitors = new Exa('key', new ClientOptions(httpClient: $http))->monitors;

        $results = $monitors->getAll(new MonitorPageOptions(MonitorListType::All, limit: 2, status: 'active'));

        self::assertCount(3, $results);
        self::assertNull($results[0]->type);
        self::assertSame('energy policy', $results[0]->search->query ?? null);
        self::assertSame('url', $results[1]->type);
        self::assertSame(['https://example.test/pricing'], $results[1]->urls);
        self::assertSame('limit=2&status=active&type=all', $http->requests[0]->getUri()->getQuery());
        self::assertSame('cursor=monitors%20next&limit=2&status=active&type=all', $http->last()->getUri()->getQuery());

        $monitors->list(new MonitorPageOptions(MonitorListType::Url));
        self::assertSame('type=url', $http->last()->getUri()->getQuery());
    }

    public function testPageChecksCanBeReadAcrossAUrlRun(): void
    {
        $http = new QueueClient()
            ->enqueue($this->fixture('url-run-page'))
            ->enqueue($this->fixture('url-run-last-page'))
            ->enqueue($this->fixture('url-run-pending'));
        $runs = new Exa('key', new ClientOptions(httpClient: $http))->monitors->runs;
        $first = $runs->get('monitor/url', 'run/one', new RequestOptions(headers: ['x-test' => 'yes']));

        self::assertSame('/monitors/monitor%2Furl/runs/run%2Fone', $http->last()->getUri()->getPath());
        self::assertSame('yes', $http->last()->getHeaderLine('x-test'));
        self::assertSame('url', $first->type);
        self::assertNotNull($first->urlResults);
        self::assertTrue($first->urlResults->hasMore);
        self::assertSame('run next', $first->urlResults->nextCursor);
        $changed = $first->urlResults->data[0];
        self::assertTrue($changed->hasChange);
        self::assertInstanceOf(stdClass::class, $changed->content);
        self::assertSame(80, $changed->content->price ?? null);
        self::assertSame("--- previous\n+++ current\n-\$90\n+\$80", $changed->diff);
        self::assertSame('2026-12-19T08:00:00Z', $changed->previousFetchedAt);
        self::assertSame('run next', $first->output->nextCursor ?? null);

        $last = $runs->getUrl(
            'monitor/url',
            'run/one',
            new UrlRunOptions(cursor: $first->urlResults->nextCursor, limit: 1),
        );
        self::assertSame('cursor=run%20next&limit=1', $http->last()->getUri()->getQuery());
        self::assertNotNull($last->urlResults);
        self::assertFalse($last->urlResults->hasMore);
        $failed = $last->urlResults->data[0];
        self::assertFalse($failed->hasChange);
        self::assertSame(503, $failed->statusCode);
        self::assertSame('CRAWL_HTTP_503', $failed->error->tag ?? null);
        self::assertNull($failed->content);
        self::assertNull($failed->fetchedAt);

        $pending = $runs->getUrl('monitor/url', 'run/two', new UrlRunOptions(hasChange: false));
        self::assertSame('hasChange=false', $http->last()->getUri()->getQuery());
        self::assertNull($pending->urlResults);
    }

    /**
     * @return iterable<string, array{?string, ?array<int, string>}>
     */
    public static function invalidCreateUrls(): iterable
    {
        yield 'neither URL field' => [null, null];
        yield 'both URL fields' => ['https://example.test', ['https://example.test/other']];
        yield 'empty list' => [null, []];
        yield 'non-consecutive keys' => [null, [1 => 'https://example.test']];
    }

    /**
     * @param array<int, string>|null $urls
     */
    #[DataProvider('invalidCreateUrls')]
    public function testInvalidCreateUrlOptions(?string $url, ?array $urls): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CreateUrlMonitor(new Webhook('https://example.test/hook'), url: $url, urls: $urls);
    }

    public function testUpdateRejectsBothUrlFields(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new UpdateUrlMonitor(url: 'https://example.test', urls: ['https://example.test/other']);
    }

    public function testUpdateRejectsEmptyUrlList(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new UpdateUrlMonitor(urls: []);
    }

    public function testResultLimitIsCappedAtOneHundred(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new UrlRunOptions(limit: 101);
    }

    private function fixture(string $name): string
    {
        $response = file_get_contents(__DIR__ . '/../../Fixture/Monitors/' . $name . '.json');
        self::assertIsString($response);

        return $response;
    }
}

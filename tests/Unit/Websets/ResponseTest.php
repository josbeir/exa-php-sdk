<?php

declare(strict_types=1);

namespace Exa\Tests\Unit\Websets;

use Closure;
use Exa\Websets\Enrichments\Enrichment;
use Exa\Websets\Imports\Import;
use Exa\Websets\Items\Company;
use Exa\Websets\Items\EnrichmentResult;
use Exa\Websets\Items\Evaluation;
use Exa\Websets\Items\Item;
use Exa\Websets\Items\Person;
use Exa\Websets\Items\Properties;
use Exa\Websets\Items\Publication;
use Exa\Websets\Items\Reference;
use Exa\Websets\Monitors\Monitor;
use Exa\Websets\Monitors\MonitorRun;
use Exa\Websets\Preview;
use Exa\Websets\Searches\CostDollars;
use Exa\Websets\Searches\Search;
use Exa\Websets\Webhooks\Webhook;
use Exa\Websets\Webhooks\WebhookAttempt;
use JsonSerializable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ResponseTest extends TestCase
{
    /**
     * @return array<string, array{Closure(stdClass): JsonSerializable, stdClass}>
     */
    public static function snapshots(): array
    {
        return [
            'preview' => [Preview::fromWire(...), (object) ['search' => new stdClass()]],
            'enrichment' => [
                Enrichment::fromWire(...),
                (object) ['id' => 'e', 'status' => 'pending', 'options' => null],
            ],
            'import' => [
                Import::fromWire(...),
                (object) ['id' => 'i', 'status' => 'failed', 'failedMessage' => 'Invalid file'],
            ],
            'company' => [Company::fromWire(...), (object) ['name' => 'Example', 'employees' => null]],
            'enrichment result' => [
                EnrichmentResult::fromWire(...),
                (object) ['status' => 'pending', 'result' => null],
            ],
            'evaluation' => [
                Evaluation::fromWire(...),
                (object) ['satisfied' => 'unclear', 'reasoning' => 'No evidence'],
            ],
            'item' => [Item::fromWire(...), (object) ['id' => 'item', 'evaluations' => [], 'enrichments' => null]],
            'person' => [Person::fromWire(...), (object) ['name' => 'Sam', 'company' => null]],
            'properties' => [
                Properties::fromWire(...),
                (object) ['type' => 'future_entity', 'details' => new stdClass()],
            ],
            'publication' => [Publication::fromWire(...), (object) ['title' => 'Report', 'author' => null]],
            'reference' => [Reference::fromWire(...), (object) ['url' => 'https://example.test', 'snippet' => null]],
            'monitor' => [Monitor::fromWire(...), (object) ['id' => 'm', 'status' => 'enabled', 'lastRun' => null]],
            'monitor run' => [
                MonitorRun::fromWire(...),
                (object) ['id' => 'r', 'status' => 'running', 'completedAt' => null],
            ],
            'costs' => [CostDollars::fromWire(...), (object) ['search' => 0, 'total' => 1.25]],
            'search' => [
                Search::fromWire(...),
                (object) ['id' => 's', 'status' => 'running', 'scope' => [], 'metadata' => new stdClass()],
            ],
            'webhook' => [Webhook::fromWire(...), (object) ['id' => 'h', 'status' => 'active', 'secret' => null]],
            'attempt' => [WebhookAttempt::fromWire(...), (object) ['id' => 'a', 'responseBody' => null]],
        ];
    }

    /**
     * @param Closure(stdClass): JsonSerializable $decode
     */
    #[DataProvider('snapshots')]
    public function testSerializationPreservesOriginalFieldsAndReturnsAFreshObject(
        Closure $decode,
        stdClass $wire,
    ): void {
        $wire->futureField = false;
        $expected = json_encode($wire, JSON_THROW_ON_ERROR);
        $model = $decode($wire);
        /**
         * @var mixed $copy
         */
        $copy = $model->jsonSerialize();
        self::assertInstanceOf(stdClass::class, $copy);
        $copy->futureField = true;
        self::assertJsonStringEqualsJsonString($expected, json_encode($model, JSON_THROW_ON_ERROR));
    }

    public function testDeliveryMetadataDoesNotCoerceStringsToNumbersOrBooleans(): void
    {
        $raw = (object) ['id' => 'a', 'attempt' => '1', 'successful' => 'false', 'responseStatusCode' => '503'];
        $attempt = WebhookAttempt::fromWire($raw);
        self::assertNull($attempt->attempt);
        self::assertNull($attempt->successful);
        self::assertNull($attempt->responseStatusCode);
        self::assertEquals($raw, $attempt->jsonSerialize());
    }

    public function testAZeroStatusAndFailedDeliveryRemainDistinctFromMissingFields(): void
    {
        $attempt = WebhookAttempt::fromWire((object) [
            'id' => 'a',
            'attempt' => 1,
            'successful' => false,
            'responseStatusCode' => 0,
        ]);
        self::assertSame(1, $attempt->attempt);
        self::assertFalse($attempt->successful);
        self::assertSame(0, $attempt->responseStatusCode);
    }
}

<?php

declare(strict_types=1);

namespace Exa\Tests\Contract\Websets;

use Exa\ClientOptions;
use Exa\Exa;
use Exa\Exception\CancelledException;
use Exa\Exception\ExaException;
use Exa\Exception\ProtocolException;
use Exa\Exception\TransportException;
use Exa\Tests\Support\QueueClient;
use Exa\Transport\Cancellation;
use Exa\Transport\RequestOptions;
use Exa\Websets\Entity;
use Exa\Websets\EntityType;
use Exa\Websets\Imports\CreateImport;
use Exa\Websets\Imports\CsvOptions;
use Exa\Websets\Imports\UpdateImport;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException as SymfonyException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ImportsTest extends TestCase
{
    private const string CREATED = '{"id":"i","status":"pending","uploadUrl":"https://storage.example.test/csv?sig=test%2B1"}';

    private const string DONE = '{"id":"i","status":"completed"}';

    public function testAutomaticUploadUsesOriginalBytesAndIsolatedRequest(): void
    {
        $csv = "name,url\r\nÉxa,https://example.test\r\n  \nAcme,https://acme.test\n";
        $http = new QueueClient()
            ->enqueue(self::CREATED)
            ->enqueue('', 204);
        $keys = 0;
        $imports = new Exa(static function () use (&$keys): string {
            ++$keys;
            return 'key';
        }, new ClientOptions(httpClient: $http))->websets->imports;
        $result = $imports->create(
            new CreateImport(new Entity(EntityType::Company), 'Contacts', csv: new CsvOptions(1)),
            csv: $csv,
            options: new RequestOptions(
                body: ['metadata' => (object) ['project' => 'test']],
                query: ['a' => 1],
                headers: ['x-extra' => 'private'],
            ),
        );
        self::assertSame(1, $keys);
        self::assertSame('pending', $result->status);
        self::assertCount(2, $http->requests);
        $registration = $http->requests[0];
        self::assertSame('Bearer key', $registration->getHeaderLine('Authorization'));
        self::assertSame('POST', $registration->getMethod());
        self::assertSame('/websets/v0/imports?a=1', $registration->getRequestTarget());
        self::assertJsonStringEqualsJsonString(
            '{"format":"csv","size":'
            . strlen($csv)
            . ',"count":2,"title":"Contacts","csv":{"identifier":1},"entity":{"type":"company"},"metadata":{"project":"test"}}',
            (string) $registration->getBody(),
        );
        $upload = $http->last();
        self::assertSame('PUT', $upload->getMethod());
        self::assertSame($result->uploadUrl, (string) $upload->getUri());
        self::assertSame($csv, (string) $upload->getBody());
        foreach (['authorization', 'x-api-key', 'x-extra', 'content-type'] as $header) {
            self::assertFalse($upload->hasHeader($header));
        }
    }

    public function testManualRegistrationAndLifecycle(): void
    {
        $http = new QueueClient()
            ->enqueue(self::CREATED)
            ->enqueue(self::CREATED)
            ->enqueue(self::DONE)
            ->enqueue(self::DONE)
            ->enqueue('{"data":[{"id":"i","status":"completed"}],"hasMore":false}')
            ->enqueue(self::DONE);
        $imports = new Exa('key', new ClientOptions(httpClient: $http))->websets->imports;
        $import = $imports->create(new CreateImport(new Entity(EntityType::Person), size: 30, count: 2));
        self::assertCount(1, $http->requests);
        self::assertSame(30, $http->json()->size ?? null);
        $seen = [];
        $imports->waitUntilCompleted($import->id, intervalMs: 1, onPoll: static function (string $status) use (
            &$seen,
        ): void {
            $seen[] = $status;
        });
        self::assertSame(['pending', 'completed'], $seen);
        self::assertSame('GET', $http->last()->getMethod());
        self::assertSame('/websets/v0/imports/i', $http->last()->getRequestTarget());
        $imports->update('i', new UpdateImport('Customers'));
        self::assertSame('PATCH', $http->last()->getMethod());
        self::assertSame('/websets/v0/imports/i', $http->last()->getRequestTarget());
        self::assertSame('Customers', $http->json()->title ?? null);
        self::assertCount(1, $imports->getAll());
        self::assertSame('/websets/v0/imports', $http->last()->getRequestTarget());
        $imports->delete('i');
        self::assertSame('DELETE', $http->last()->getMethod());
        self::assertSame('/websets/v0/imports/i', $http->last()->getRequestTarget());
    }

    /**
     * @return list<array{string, int|null}>
     */
    public static function invalidFiles(): array
    {
        return [
            ['',           null],
            ["url\n \r\n", null],
            ['manual',     52_428_801],
        ];
    }

    #[DataProvider('invalidFiles')]
    public function testRejectsInvalidFilesBeforeRegistration(string $csv, ?int $size): void
    {
        $http = new QueueClient();
        $imports = new Exa('key', new ClientOptions(httpClient: $http))->websets->imports;
        $this->expectException(InvalidArgumentException::class);
        $imports->create(
            new CreateImport(new Entity(EntityType::Person), size: $size, count: 1),
            csv: $size === null ? $csv : null,
        );
    }

    public function testUploadErrorsDoNotDiscloseSignedUrls(): void
    {
        $http = new QueueClient()
            ->enqueue(self::CREATED)
            ->enqueue('signature invalid', 403);
        $imports = new Exa('key', new ClientOptions(httpClient: $http))->websets->imports;
        $this->expectException(ExaException::class);
        $this->expectExceptionCode(403);
        $this->expectExceptionMessageMatches('/^CSV upload failed with HTTP status 403\.$/');
        $imports->create(new CreateImport(new Entity(EntityType::Company), 'Test'), csv: "url\nexample.test");
    }

    public function testUploadTransportFailureDoesNotExposeTheSignedUrl(): void
    {
        $client = new MockHttpClient([
            new MockResponse(self::CREATED),
            static function (string $method, string $url): never {
                self::assertSame('PUT', $method);
                self::assertStringContainsString('sig=', $url);
                throw new SymfonyException('Failed to connect to ' . $url);
            },
        ]);
        $imports = new Exa('key', new ClientOptions(httpClient: new Psr18Client($client)))->websets->imports;
        try {
            $imports->create(new CreateImport(new Entity(EntityType::Company), 'Test'), csv: "url\nexample.test");
            self::fail('Expected a failed CSV upload.');
        } catch (TransportException $transportException) {
            self::assertSame('Could not send the CSV upload.', $transportException->getMessage());
            self::assertNull($transportException->getPrevious());
        }
    }

    public function testInvalidUploadTarget(): void
    {
        $http = new QueueClient()->enqueue('{"id":"i","status":"pending","uploadUrl":"http://example.test"}');
        $imports = new Exa('key', new ClientOptions(httpClient: $http))->websets->imports;
        $this->expectException(ProtocolException::class);
        $imports->create(new CreateImport(new Entity(EntityType::Company), 'Test'), csv: "url\nexample.test");
    }

    public function testFailureStopsPolling(): void
    {
        $http = new QueueClient()->enqueue('{"id":"i","status":"failed","failedMessage":"Bad rows"}');
        $this->expectException(ExaException::class);
        $this->expectExceptionMessageMatches('/Bad rows/');
        new Exa('key', new ClientOptions(httpClient: $http))->websets->imports->waitUntilCompleted('i');
    }

    public function testCancelledUploadSkipsRegistration(): void
    {
        $cancel = new Cancellation();
        $cancel->cancel();

        $imports = new Exa('key', new ClientOptions(httpClient: new QueueClient()))->websets->imports;
        $this->expectException(CancelledException::class);
        $imports->create(
            new CreateImport(new Entity(EntityType::Company), 'Test'),
            csv: "url\nexample.test",
            options: new RequestOptions(cancellation: $cancel),
        );
    }
}

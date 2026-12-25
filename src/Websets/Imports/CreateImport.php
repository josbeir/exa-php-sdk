<?php

declare(strict_types=1);

namespace Exa\Websets\Imports;

use Exa\Internal\Wire;
use Exa\Websets\Entity;
use InvalidArgumentException;
use SensitiveParameter;
use stdClass;

/**
 * CSV import settings. Supply size and count only for a manual upload.
 */
readonly class CreateImport
{
    /**
     * @param Entity $entity Entity type in the file.
     * @param string|null $title Name of the import.
     * @param stdClass|null $metadata Application metadata.
     * @param CsvOptions|null $csv Identifier column settings.
     * @param int|null $size File size in bytes for manual registration.
     * @param int|null $count Number of records excluding the header for manual registration.
     */
    public function __construct(
        public Entity $entity,
        public ?string $title = null,
        public ?stdClass $metadata = null,
        public ?CsvOptions $csv = null,
        public ?int $size = null,
        public ?int $count = null,
    ) {}

    /**
     * Build the registration payload before sending any bytes to Exa.
     * @internal
     */
    public function registration(#[SensitiveParameter] ?string $bytes): stdClass
    {
        $size = $bytes === null ? $this->size : strlen($bytes);
        if ($size === null || $size < 1 || $size > (50 * 1024 * 1024)) {
            throw new InvalidArgumentException('CSV size must be between 1 byte and 50 MiB.');
        }
        $count = $bytes === null ? $this->count : $this->countRecords($bytes);
        if ($count === null || $count < 1) {
            throw new InvalidArgumentException('A CSV import requires at least one data record after the header.');
        }
        return Wire::present([
            'format' => 'csv',
            'entity' => $this->entity,
            'title' => $this->title,
            'metadata' => $this->metadata,
            'csv' => $this->csv,
            'size' => $size,
            'count' => $count,
        ]);
    }

    /**
     * Match the JS SDK's nonblank line count without allocating a list of lines.
     */
    private function countRecords(#[SensitiveParameter] string $bytes): int
    {
        $count = -1;
        $length = strlen($bytes);
        for ($offset = 0; $offset < $length; $offset += $width + 1) {
            $width = strcspn($bytes, characters: "\n", offset: $offset);
            if (strspn($bytes, characters: " \t\r\v\f", offset: $offset, length: $width) < $width) {
                ++$count;
            }
        }
        return $count;
    }
}

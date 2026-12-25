<?php

declare(strict_types=1);

namespace Exa\Monitors;

use Exa\Exception\ProtocolException;
use Exa\Internal\Wire;
use stdClass;

/**
 * The outcome of checking one page during a URL Monitor run.
 */
readonly class UrlChange
{
    /**
     * Represent the check and any change or failure it reported.
     *
     * @param string $url Monitored page URL.
     * @param bool $hasChange Whether the check reported a change.
     * @param int|null $statusCode HTTP status of a failed fetch, when available.
     * @param string|null $fetchedAt Fetch timestamp, when Exa has a page copy.
     * @param string|null $previousFetchedAt Timestamp of the baseline copy, when available.
     * @param string|stdClass|null $content Summary of the change, as text or an object matching the output schema.
     * @param string|null $diff Unified text diff, when a change is reported.
     * @param stdClass|null $error Failure details, including the server's error tag when available.
     */
    public function __construct(
        public string $url,
        public bool $hasChange,
        public ?int $statusCode,
        public ?string $fetchedAt,
        public ?string $previousFetchedAt,
        public string|stdClass|null $content,
        public ?string $diff,
        public ?stdClass $error,
    ) {}

    /**
     * Decode a page check returned by Exa.
     *
     * @internal
     * @param stdClass $value Decoded entry from the run's results.
     */
    public static function fromWire(stdClass $value): self
    {
        /**
         * @var mixed $hasChange
         */
        $hasChange = $value->hasChange ?? null;
        if (!is_bool($hasChange)) {
            throw new ProtocolException('Exa response field hasChange must be a boolean.');
        }

        return new self(
            Wire::requiredString($value->url ?? null, 'url'),
            $hasChange,
            is_int($value->statusCode ?? null) ? $value->statusCode : null,
            Wire::string($value->fetchedAt ?? null),
            Wire::string($value->previousFetchedAt ?? null),
            Wire::string($value->content ?? null) ?? Wire::object($value->content ?? null),
            Wire::string($value->diff ?? null),
            Wire::object($value->error ?? null),
        );
    }
}

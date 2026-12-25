<?php

declare(strict_types=1);

namespace Exa\Websets\Webhooks;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * One HTTP delivery attempt for a subscribed event.
 */
readonly class WebhookAttempt implements JsonSerializable
{
    /**
     * @param string $id Resource identifier.
     * @param string|null $eventId Event id.
     * @param string|null $eventType Event type.
     * @param string|null $webhookId Webhook id.
     * @param string|null $url Url.
     * @param int|null $attempt Attempt.
     * @param string|null $attemptedAt Attempted at.
     * @param bool|null $successful Successful.
     * @param int|null $responseStatusCode Response status code.
     * @param stdClass|null $responseHeaders Response headers.
     * @param string|null $responseBody Response body.
     * @param string|null $object Object.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public ?string $eventId,
        public ?string $eventType,
        public ?string $webhookId,
        public ?string $url,
        public ?int $attempt,
        public ?string $attemptedAt,
        public ?bool $successful,
        public ?int $responseStatusCode,
        public ?stdClass $responseHeaders,
        public ?string $responseBody,
        public ?string $object,
        private stdClass $raw,
    ) {}

    /**
     * Decode a Websets response.
     *
     * @internal
     */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::string($value->eventId ?? null),
            Wire::string($value->eventType ?? null),
            Wire::string($value->webhookId ?? null),
            Wire::string($value->url ?? null),
            is_int($value->attempt ?? null) ? $value->attempt : null,
            Wire::string($value->attemptedAt ?? null),
            is_bool($value->successful ?? null) ? $value->successful : null,
            is_int($value->responseStatusCode ?? null) ? $value->responseStatusCode : null,
            Wire::object($value->responseHeaders ?? null),
            Wire::string($value->responseBody ?? null),
            Wire::string($value->object ?? null),
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

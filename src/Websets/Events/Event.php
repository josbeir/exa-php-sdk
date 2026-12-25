<?php

declare(strict_types=1);

namespace Exa\Websets\Events;

use Exa\Exception\ProtocolException;
use Exa\Internal\Wire;
use Exa\Websets\Imports\Import;
use Exa\Websets\Items\Item;
use Exa\Websets\Monitors\Monitor;
use Exa\Websets\Monitors\MonitorRun;
use Exa\Websets\Searches\Search;
use Exa\Websets\Webset;
use JsonSerializable;
use stdClass;

/**
 * A Websets notification and the resource snapshot at the time of the event.
 */
readonly class Event implements JsonSerializable
{
    /**
     * @param string $id Event identifier.
     * @param string $type Event name, including names introduced after this SDK release.
     * @param string|null $createdAt Timestamp of the notification.
     * @param string|null $object Resource kind.
     * @param Webset|Search|Item|Import|Monitor|MonitorRun|stdClass $data Snapshot, or the original object for unrecognized events.
     * @param stdClass $raw Original event.
     */
    private function __construct(
        public string $id,
        public string $type,
        public ?string $createdAt,
        public ?string $object,
        public Webset|Search|Item|Import|Monitor|MonitorRun|stdClass $data,
        private stdClass $raw,
    ) {}

    /**
     * Decode an event using the upstream event discriminator.
     * @internal
     */
    public static function fromWire(stdClass $value): self
    {
        $type = Wire::requiredString($value->type ?? null, 'type');
        $data = Wire::object($value->data ?? null) ?? throw new ProtocolException('Expected an object in event data.');
        $snapshot = match (EventType::tryFrom($type)) {
            EventType::WebsetCreated,
            EventType::WebsetDeleted,
            EventType::WebsetIdle,
            EventType::WebsetPaused,
                => Webset::fromWire($data),
            EventType::WebsetSearchCreated,
            EventType::WebsetSearchUpdated,
            EventType::WebsetSearchCanceled,
            EventType::WebsetSearchCompleted,
                => Search::fromWire($data),
            EventType::WebsetItemCreated, EventType::WebsetItemEnriched => Item::fromWire($data),
            EventType::ImportCreated, EventType::ImportCompleted => Import::fromWire($data),
            EventType::MonitorCreated, EventType::MonitorUpdated, EventType::MonitorDeleted => Monitor::fromWire($data),
            EventType::MonitorRunCreated, EventType::MonitorRunCompleted => MonitorRun::fromWire($data),
            EventType::WebsetExportCreated, EventType::WebsetExportCompleted, null => $data,
        };
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            $type,
            Wire::string($value->createdAt ?? null),
            Wire::string($value->object ?? null),
            $snapshot,
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

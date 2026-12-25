<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Change the schedule, search configuration or state of an existing monitor.
 */
readonly class UpdateMonitor implements JsonSerializable
{
    /**
     * @param MonitorStatus|null $status Current state.
     * @param Cadence|null $cadence Cadence.
     * @param SearchBehavior|null $behavior How to handle existing results.
     * @param stdClass|null $metadata Application metadata.
     */
    public function __construct(
        public ?MonitorStatus $status = null,
        public ?Cadence $cadence = null,
        public ?SearchBehavior $behavior = null,
        public ?stdClass $metadata = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

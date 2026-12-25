<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * When the monitor runs, using a cron expression in the supplied time zone.
 */
readonly class Cadence implements JsonSerializable
{
    /**
     * @param string $cron Cron.
     * @param string $timezone Timezone.
     */
    public function __construct(
        public string $cron,
        public string $timezone,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

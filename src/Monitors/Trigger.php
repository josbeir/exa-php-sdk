<?php

declare(strict_types=1);

namespace Exa\Monitors;

/**
 * The schedule for a monitor, such as an interval of 1d.
 */
readonly class Trigger
{
    /**
     * Choose when a monitor runs.
     *
     * @param string $period Interval between runs, such as 1d.
     * @param string $type Schedule type. Defaults to interval.
     */
    public function __construct(
        public string $period,
        public string $type = 'interval',
    ) {}
}

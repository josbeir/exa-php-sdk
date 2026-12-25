<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

/**
 * Requested state of a Webset monitor.
 */
enum MonitorStatus: string
{
    case Enabled = 'enabled';
    case Disabled = 'disabled';
}

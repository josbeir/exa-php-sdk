<?php

declare(strict_types=1);

namespace Exa\Monitors;

/**
 * Which kinds of monitors to list.
 */
enum MonitorListType: string
{
    case Search = 'search';
    case Url = 'url';
    case All = 'all';
}

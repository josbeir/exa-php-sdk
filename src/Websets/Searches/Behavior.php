<?php

declare(strict_types=1);

namespace Exa\Websets\Searches;

/**
 * Append results or replace the existing set.
 */
enum Behavior: string
{
    case Append = 'append';
    case Override = 'override';
}

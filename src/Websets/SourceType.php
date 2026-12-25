<?php

declare(strict_types=1);

namespace Exa\Websets;

/**
 * Collections usable as Webset sources.
 */
enum SourceType: string
{
    case Import = 'import';
    case Webset = 'webset';
}

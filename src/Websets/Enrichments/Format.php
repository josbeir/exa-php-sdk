<?php

declare(strict_types=1);

namespace Exa\Websets\Enrichments;

/**
 * Formats for information extracted from items.
 */
enum Format: string
{
    case Text = 'text';
    case Date = 'date';
    case Number = 'number';
    case Options = 'options';
    case Email = 'email';
    case Phone = 'phone';
    case Url = 'url';
}

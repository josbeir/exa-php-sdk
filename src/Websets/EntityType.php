<?php

declare(strict_types=1);

namespace Exa\Websets;

/**
 * Kinds of entities supported by Websets.
 */
enum EntityType: string
{
    case Company = 'company';
    case Person = 'person';
    case Article = 'article';
    case ResearchPaper = 'research_paper';
    case Custom = 'custom';
}

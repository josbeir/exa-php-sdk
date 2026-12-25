<?php

declare(strict_types=1);

namespace Exa\Websets;

use Exa\Internal\Wire;
use Exa\Websets\Enrichments\CreateEnrichment;
use Exa\Websets\Searches\Behavior;
use Exa\Websets\Searches\CreateSearch;
use InvalidArgumentException;
use JsonSerializable;
use stdClass;

/**
 * Create a Webset with optional starting sources, search and enrichments.
 */
readonly class CreateWebset implements JsonSerializable
{
    /**
     * @param CreateSearch|null $search Search configuration.
     * @param list<CreateEnrichment>|null $enrichments Enrichments.
     * @param list<Source>|null $exclude Sources to omit.
     * @param list<Source>|null $import Sources to include.
     * @param string|null $externalId Identifier supplied by the application.
     * @param stdClass|null $metadata Application metadata.
     */
    public function __construct(
        public ?CreateSearch $search = null,
        public ?array $enrichments = null,
        public ?array $exclude = null,
        public ?array $import = null,
        public ?string $externalId = null,
        public ?stdClass $metadata = null,
    ) {
        if ($search?->behavior instanceof Behavior || $search?->metadata instanceof stdClass) {
            throw new InvalidArgumentException('Search behavior and search metadata require a separate Webset search.');
        }
    }

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

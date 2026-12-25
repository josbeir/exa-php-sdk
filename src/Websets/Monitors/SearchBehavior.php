<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\Internal\Wire;
use Exa\Websets\Entity;
use Exa\Websets\Searches\Behavior;
use Exa\Websets\Searches\Criterion;
use JsonSerializable;
use stdClass;

/**
 * Search to run on each scheduled execution.
 */
readonly class SearchBehavior implements JsonSerializable
{
    /**
     * @param Behavior $behavior How to handle existing results.
     * @param int $count Number of records.
     * @param string|null $query Search instructions.
     * @param list<Criterion>|null $criteria Conditions to check against each result.
     * @param Entity|null $entity Kind of result to find.
     */
    public function __construct(
        public Behavior $behavior,
        public int $count,
        public ?string $query = null,
        public ?array $criteria = null,
        public ?Entity $entity = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return (object) ['type' => 'search', 'config' => Wire::present(get_object_vars($this))];
    }
}

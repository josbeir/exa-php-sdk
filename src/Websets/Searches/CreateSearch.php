<?php

declare(strict_types=1);

namespace Exa\Websets\Searches;

use Exa\Internal\Wire;
use Exa\Websets\Entity;
use Exa\Websets\Source;
use JsonSerializable;
use stdClass;

/**
 * Search instructions for a new or existing Webset. Set behavior when starting a separate search.
 */
readonly class CreateSearch implements JsonSerializable
{
    /**
     * @param string $query Search instructions.
     * @param int $count Number of records.
     * @param Entity|null $entity Kind of result to find.
     * @param list<Criterion>|null $criteria Conditions to check against each result.
     * @param list<Source>|null $exclude Sources to omit.
     * @param int|null $maxPeoplePerCompany Maximum number of people per company.
     * @param bool|null $recall Recall estimation.
     * @param list<Scope>|null $scope Sources to search within.
     * @param Behavior|null $behavior How to handle existing results.
     * @param stdClass|null $metadata Application metadata.
     */
    public function __construct(
        public string $query,
        public int $count,
        public ?Entity $entity = null,
        public ?array $criteria = null,
        public ?array $exclude = null,
        public ?int $maxPeoplePerCompany = null,
        public ?bool $recall = null,
        public ?array $scope = null,
        public ?Behavior $behavior = null,
        public ?stdClass $metadata = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

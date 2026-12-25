<?php

declare(strict_types=1);

namespace Exa\Websets\Searches;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * A search and its progress within a Webset.
 */
readonly class Search implements JsonSerializable
{
    /**
     * Creation timestamp.
     */
    public ?string $createdAt;

    /**
     * Last modification timestamp.
     */
    public ?string $updatedAt;

    /**
     * Resource kind.
     */
    public ?string $object;

    /**
     * @param string $id Resource identifier.
     * @param string $status Current state.
     * @param string|null $websetId Webset id.
     * @param string|null $query Search instructions.
     * @param int|null $count Number of records.
     * @param string|null $behavior How to handle existing results.
     * @param string|null $canceledAt Canceled at.
     * @param string|null $canceledReason Canceled reason.
     * @param CostDollars|null $costDollars Cost breakdown in US dollars.
     * @param list<stdClass> $criteria Conditions to check against each result.
     * @param stdClass|null $entity Kind of result to find.
     * @param list<stdClass> $exclude Sources to omit.
     * @param int|null $maxPeoplePerCompany Maximum number of people per company.
     * @param stdClass|null $metadata Application metadata.
     * @param stdClass|null $progress Progress.
     * @param stdClass|null $recall Recall estimation.
     * @param list<stdClass> $scope Sources to search within.
     * @param stdClass $raw Complete response including unknown fields.
     */
    private function __construct(
        public string $id,
        public string $status,
        public ?string $websetId,
        public ?string $query,
        public ?int $count,
        public ?string $behavior,
        public ?string $canceledAt,
        public ?string $canceledReason,
        public ?CostDollars $costDollars,
        public array $criteria,
        public ?stdClass $entity,
        public array $exclude,
        public ?int $maxPeoplePerCompany,
        public ?stdClass $metadata,
        public ?stdClass $progress,
        public ?stdClass $recall,
        public array $scope,
        private stdClass $raw,
    ) {
        $this->createdAt = Wire::string($raw->createdAt ?? null);
        $this->updatedAt = Wire::string($raw->updatedAt ?? null);
        $this->object = Wire::string($raw->object ?? null);
    }

    /**
     * Decode a Websets response.
     *
     * @internal
     */
    public static function fromWire(stdClass $value): self
    {
        return new self(
            Wire::requiredString($value->id ?? null, 'id'),
            Wire::requiredString($value->status ?? null, 'status'),
            Wire::string($value->websetId ?? null),
            Wire::string($value->query ?? null),
            is_int($value->count ?? null) ? $value->count : null,
            Wire::string($value->behavior ?? null),
            Wire::string($value->canceledAt ?? null),
            Wire::string($value->canceledReason ?? null),
            ($value->costDollars ?? null) instanceof stdClass ? CostDollars::fromWire($value->costDollars) : null,
            ($value->criteria ?? null) !== null ? Wire::requiredObjects($value->criteria, 'criteria') : [],
            Wire::object($value->entity ?? null),
            ($value->exclude ?? null) !== null ? Wire::requiredObjects($value->exclude, 'exclude') : [],
            is_int($value->maxPeoplePerCompany ?? null) ? $value->maxPeoplePerCompany : null,
            Wire::object($value->metadata ?? null),
            Wire::object($value->progress ?? null),
            Wire::object($value->recall ?? null),
            ($value->scope ?? null) !== null ? Wire::requiredObjects($value->scope, 'scope') : [],
            $value,
        );
    }

    public function jsonSerialize(): stdClass
    {
        return clone $this->raw;
    }
}

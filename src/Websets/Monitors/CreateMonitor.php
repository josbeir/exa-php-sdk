<?php

declare(strict_types=1);

namespace Exa\Websets\Monitors;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Schedule searches for a Webset.
 */
readonly class CreateMonitor implements JsonSerializable
{
    /**
     * @param string $websetId Webset id.
     * @param Cadence $cadence Cadence.
     * @param SearchBehavior $behavior How to handle existing results.
     * @param stdClass|null $metadata Application metadata.
     */
    public function __construct(
        public string $websetId,
        public Cadence $cadence,
        public SearchBehavior $behavior,
        public ?stdClass $metadata = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

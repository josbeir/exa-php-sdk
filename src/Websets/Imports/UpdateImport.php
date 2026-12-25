<?php

declare(strict_types=1);

namespace Exa\Websets\Imports;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Change an import title or its application metadata.
 */
readonly class UpdateImport implements JsonSerializable
{
    /**
     * @param string|null $title Title.
     * @param stdClass|null $metadata Application metadata.
     */
    public function __construct(
        public ?string $title = null,
        public ?stdClass $metadata = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

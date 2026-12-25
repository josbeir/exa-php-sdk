<?php

declare(strict_types=1);

namespace Exa\Websets\Imports;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Optional CSV identifier column.
 */
readonly class CsvOptions implements JsonSerializable
{
    /**
     * @param int|null $identifier Index of the identifying column.
     */
    public function __construct(
        public ?int $identifier = null,
    ) {}

    public function jsonSerialize(): stdClass
    {
        return Wire::present(get_object_vars($this));
    }
}

<?php

declare(strict_types=1);

namespace Xumaflux\Filterable\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
final readonly class FilterMethod
{
    /**
     * Class constructor.
     *
     * @param string|null $alias
     */
    public function __construct(
        public ?string $alias = null,
    ) {
        //
    }
}

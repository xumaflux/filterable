<?php

declare(strict_types=1);

namespace Xumaflux\Filterable\Attributes;

use Attribute;
use InvalidArgumentException;

#[Attribute(Attribute::TARGET_METHOD)]
final readonly class FilterMethod
{
    /**
     * Class constructor.
     *
     * @param non-empty-string|null $alias
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public ?string $alias = null,
    ) {
        if ($alias !== null && mb_trim($alias) === '') {
            throw new InvalidArgumentException('The filter alias cannot be empty.');
        }
    }
}

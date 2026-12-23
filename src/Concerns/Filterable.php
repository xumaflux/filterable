<?php

declare(strict_types=1);

namespace Xumaflux\Filterable\Concerns;

use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Xumaflux\Filterable\Contracts\Filter;
use Xumaflux\Filterable\FilterHandler;

/**
 * @mixin \Illuminate\Database\Eloquent\Model
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static> filterUsing(\Xumaflux\Filterable\Contracts\Filter<static>|class-string<\Xumaflux\Filterable\Contracts\Filter<static>> $filter)
 *
 * @phpstan-require-extends \Illuminate\Database\Eloquent\Model
 * @phpstan-ignore trait.unused
 */
trait Filterable
{
    /**
     * Apply the filter scope to a given Eloquent query builder.
     *
     * @param \Illuminate\Database\Eloquent\Builder<static> $builder
     * @param \Xumaflux\Filterable\Contracts\Filter<static>|class-string<\Xumaflux\Filterable\Contracts\Filter<static>> $filter
     * @return void
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     * @throws \ReflectionException
     */
    public function scopeFilterUsing(Builder $builder, Filter|string $filter): void
    {
        Container::getInstance()->make(FilterHandler::class)->apply($filter, $builder);
    }
}

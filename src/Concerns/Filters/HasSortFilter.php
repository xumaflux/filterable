<?php

declare(strict_types=1);

namespace Xumaflux\Filterable\Concerns\Filters;

use Illuminate\Database\Eloquent\Builder;
use Xumaflux\Filterable\Attributes\FilterMethod;

/**
 * @phpstan-require-implements \Xumaflux\Filterable\Contracts\Filter
 * @phpstan-ignore trait.unused
 */
trait HasSortFilter
{
    /**
     * The columns that can be used for sorting.
     *
     * @var array<int|string, string>
     */
    protected array $sortable = [];

    /**
     * Apply sorting to the query.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param \Illuminate\Database\Eloquent\Builder<TModel> $builder
     * @param array<array-key, mixed> $orders
     * @return void
     */
    #[FilterMethod]
    public function sort(Builder $builder, array $orders): void
    {
        if ($this->sortable === [] || $orders === []) {
            return;
        }

        $attributes = [];
        $directions = ['asc', 'desc'];

        foreach ($this->sortable as $alias => $field) {
            if (is_string($alias)) {
                $attributes[$alias] = $field;
            } else {
                $attributes[$field] = $field;
            }
        }

        foreach ($orders as $attribute => $direction) {
            if (! is_string($attribute)
                || ! isset($attributes[$attribute])
                || ! in_array($direction, $directions, true)
            ) {
                continue;
            }

            $builder->orderBy($attributes[$attribute], $direction);
        }
    }
}

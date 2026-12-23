<?php

declare(strict_types=1);

namespace Xumaflux\Filterable;

use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use Xumaflux\Filterable\Attributes\FilterMethod;
use Xumaflux\Filterable\Contracts\Filter;

final readonly class FilterHandler
{
    /**
     * Class constructor.
     *
     * @param \Illuminate\Http\Request $request
     */
    public function __construct(
        private Request $request,
    ) {
        //
    }

    /**
     * Apply the given filter to the given Eloquent query builder.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param \Xumaflux\Filterable\Contracts\Filter<TModel>|class-string<\Xumaflux\Filterable\Contracts\Filter<TModel>> $filter
     * @param \Illuminate\Database\Eloquent\Builder<TModel> $builder
     * @return void
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     * @throws \ReflectionException
     */
    public function apply(Filter|string $filter, Builder $builder): void
    {
        $filter = $this->resolveFilterInstance($filter);

        $this->applyRequestedFilters($filter, $builder);
    }

    /**
     * Resolve the given filter into a filter instance.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param \Xumaflux\Filterable\Contracts\Filter<TModel>|class-string<\Xumaflux\Filterable\Contracts\Filter<TModel>> $filter
     * @return \Xumaflux\Filterable\Contracts\Filter<TModel>
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    private function resolveFilterInstance(Filter|string $filter): Filter
    {
        return is_string($filter) ? Container::getInstance()->make($filter) : $filter;
    }

    /**
     * Determine whether the current request is a filterable HTTP request.
     *
     * @return bool
     */
    private function isFilterableRequest(): bool
    {
        return $this->request->isMethod('QUERY') && $this->request->isJson();
    }

    /**
     * Get the requested filters from the JSON payload.
     *
     * @return array<non-empty-string, mixed>
     */
    private function getRequestedFilters(): array
    {
        if (! $this->isFilterableRequest()) {
            return [];
        }

        $values = $this->request->json('filter');

        if (! is_array($values)) {
            return [];
        }

        return array_filter($values, fn(mixed $name): bool => is_string($name) && $name !== '', ARRAY_FILTER_USE_KEY);
    }

    /**
     * Get the available filter methods for the given filter instance.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param \Xumaflux\Filterable\Contracts\Filter<TModel> $filter
     * @return array<string, \ReflectionMethod>
     */
    private function getAvailableFilters(Filter $filter): array
    {
        $filters = [];

        $reflect = new ReflectionClass($filter);
        $methods = $reflect->getMethods(ReflectionMethod::IS_PUBLIC);

        foreach ($methods as $method) {
            $attribute = $method->getAttributes(FilterMethod::class)[0] ?? null;

            if ($attribute === null || $method->getNumberOfParameters() < 2) {
                continue;
            }

            $filters[$attribute->newInstance()->alias ?? Str::snake($method->getName())] = $method;
        }

        return $filters;
    }

    /**
     * Apply the requested filters to the given Eloquent query builder.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param \Xumaflux\Filterable\Contracts\Filter<TModel> $filter
     * @param \Illuminate\Database\Eloquent\Builder<TModel> $builder
     * @return void
     * @throws \ReflectionException
     */
    private function applyRequestedFilters(Filter $filter, Builder $builder): void
    {
        $requested = $this->getRequestedFilters();

        if ($requested === []) {
            return;
        }

        $available = $this->getAvailableFilters($filter);

        foreach ($requested as $alias => $value) {
            $method = $available[$alias] ?? null;

            $method?->invoke($filter, $builder, $value);
        }
    }
}

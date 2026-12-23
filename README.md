# Filterable

A simple Laravel package for filtering Eloquent queries using dedicated filter classes and JSON payloads sent in HTTP
`QUERY` requests.

Instead of filling your controllers with `if` statements and query conditions, you put each filter in its own method and
let the package match incoming request data to those methods automatically.

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Quick Start](#quick-start)
    - [1. Add the trait to your model](#1-add-the-trait-to-your-model)
    - [2. Create a filter class](#2-create-a-filter-class)
    - [3. Apply the filter in your controller](#3-apply-the-filter-in-your-controller)
    - [4. Send a request](#4-send-a-request)
- [Creating Filters](#creating-filters)
    - [Using the Artisan command](#using-the-artisan-command)
    - [Naming and aliases](#naming-and-aliases)
    - [Passing a filter instance](#passing-a-filter-instance)
- [Built-in Filters](#built-in-filters)
    - [Sorting with HasSortFilter](#sorting-with-hassortfilter)
- [Request Format](#request-format)
- [Validation](#validation)
- [Contributions](#contributions)
- [License](#license)

## Requirements

- PHP 8.4 or higher
- Laravel 13 or higher

## Installation

Install the package via Composer:

```bash
composer require xumaflux/filterable
```

Laravel will register the package automatically.

## Quick Start

### 1. Add the trait to your model

Add the `Filterable` trait to any Eloquent model you want to filter:

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Xumaflux\Filterable\Concerns\Filterable;

class User extends Model
{
    use Filterable;
}
```

### 2. Create a filter class

Generate a new filter class using Artisan:

```bash
php artisan make:filter UserFilter --model=User
```

This creates `app/Http/Filters/UserFilter.php`. Add `#[FilterMethod]` to every public method you want to make available
as a filter. Each method receives the query `$builder` first and the filter value second:

```php
namespace App\Http\Filters;

use Illuminate\Database\Eloquent\Builder;
use Xumaflux\Filterable\Attributes\FilterMethod;
use Xumaflux\Filterable\Contracts\Filter;

/**
 * @implements \Xumaflux\Filterable\Contracts\Filter<\App\Models\User>
 */
class UserFilter implements Filter
{
    /**
     * @param \Illuminate\Database\Eloquent\Builder<\App\Models\User> $builder
     */
    #[FilterMethod]
    public function status(Builder $builder, string $status): void
    {
        $builder->where('status', $status);
    }

    /**
     * @param \Illuminate\Database\Eloquent\Builder<\App\Models\User> $builder
     */
    #[FilterMethod]
    public function createdAfter(Builder $builder, string $date): void
    {
        $builder->whereDate('created_at', '>=', $date);
    }
}
```

### 3. Apply the filter in your controller

Register a `QUERY` route:

```php
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::match(['QUERY'], '/users', [UserController::class, 'index']);
```

Then call `filterUsing()` on your model:

```php
namespace App\Http\Controllers;

use App\Http\Filters\UserFilter;
use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        return User::filterUsing(UserFilter::class)->get();
    }
}
```

### 4. Send a request

Send an HTTP `QUERY` request with `Content-Type: application/json` and place your filters under the `filter` key:

```http
QUERY /users HTTP/1.1
Content-Type: application/json

{
    "filter": {
        "status": "active",
        "created_after": "2026-01-01"
    }
}
```

## Creating Filters

### Using the Artisan command

Create a basic filter class in `app/Http/Filters`:

```bash
php artisan make:filter UserFilter
```

Tie the generated class to a specific model:

```bash
php artisan make:filter UserFilter --model=User
```

Overwrite an existing filter file with `--force` (or `-f`):

```bash
php artisan make:filter UserFilter --model=User --force
```

### Naming and aliases

By default, camelCase method names are matched automatically to `snake_case` keys in the JSON request:

| Method name    | JSON key        |
|----------------|-----------------|
| `status`       | `status`        |
| `createdAfter` | `created_after` |
| `priceLte`     | `price_lte`     |

If you want a different key name in the request, pass an `alias` to `#[FilterMethod]`:

```php
#[FilterMethod(alias: 'search')]
public function searchByName(Builder $builder, string $term): void
{
    $builder->where('name', 'like', "%{$term}%");
}
```

Only `public` methods marked with `#[FilterMethod]` that accept at least two parameters are exposed as filters. Any
other helper methods in the class stay private to your filter logic.

### Passing a filter instance

When you pass a class name like `User::filterUsing(UserFilter::class)`, Laravel creates the filter for you
automatically, so you can inject services into its constructor as usual.

If you need to pass custom values yourself, you can also pass an instance directly:

```php
$users = User::filterUsing(new UserFilter($tenantId))->get();
```

## Built-in Filters

### Sorting with HasSortFilter

The package includes a `HasSortFilter` trait that adds sorting support to any filter class without writing the sorting
logic yourself.

Use the trait in your filter class and list the allowed columns in the `$sortable` property. You can use column names
directly, or map a custom alias to a database column:

```php
namespace App\Http\Filters;

use Xumaflux\Filterable\Concerns\Filters\HasSortFilter;
use Xumaflux\Filterable\Contracts\Filter;

/**
 * @implements \Xumaflux\Filterable\Contracts\Filter<\App\Models\User>
 */
class UserFilter implements Filter
{
    use HasSortFilter;

    /**
     * The columns that can be used for sorting.
     *
     * @var array<int|string, string>
     */
    protected array $sortable = [
        'name',
        'created' => 'created_at',
    ];
}
```

Then send a `sort` object inside `filter` with each field and its direction (`asc` or `desc`):

```json
{
    "filter": {
        "sort": {
            "created": "desc",
            "name": "asc"
        }
    }
}
```

Only fields listed in `$sortable` and valid directions (`asc` or `desc`) are applied. Anything else is ignored.

## Request Format

Filterable reads filters only when all of the following are true:

- The HTTP method is `QUERY`.
- The request is sent as JSON (`Content-Type: application/json`).
- The JSON body contains a `filter` object with non-empty string keys.

```json
{
    "filter": {
        "status": "active",
        "min_age": 18
    }
}
```

- If the request does not match these conditions, no filters are applied and the query runs as normal.
- Any key inside `filter` that does not match an available filter method is ignored.

## Validation

Because values from the JSON body are passed directly to your filter methods, validate incoming filters before calling
`filterUsing()`, for example, using a Laravel Form Request:

```php
public function rules(): array
{
    return [
        'filter' => ['sometimes', 'array'],
        'filter.status' => ['sometimes', 'string', 'in:active,inactive'],
        'filter.created_after' => ['sometimes', 'date'],
    ];
}
```

## Contributions

Found a bug or want to propose an improvement? Feel free to open an issue or submit a pull request.

## License

This package is open-sourced software licensed under the [MIT license](LICENSE).

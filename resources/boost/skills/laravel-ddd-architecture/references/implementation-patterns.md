# Implementation Patterns

Load this reference when implementing concrete Laravel DDD files.

## Interface Bindings

Each module that has bindings should expose an Infrastructure provider:

```text
src/Billing/Infrastructure/Providers/BillingServiceProvider.php
```

```php
<?php

declare(strict_types=1);

namespace Src\Billing\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Src\Billing\Domain\Contracts\InvoiceRepository;
use Src\Billing\Infrastructure\Persistence\Eloquent\Repositories\EloquentInvoiceRepository;
use Src\Shared\Application\Contracts\TransactionManager;
use Src\Shared\Infrastructure\Database\LaravelTransactionManager;

final class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InvoiceRepository::class, EloquentInvoiceRepository::class);
        $this->app->bind(TransactionManager::class, LaravelTransactionManager::class);
    }
}
```

Register providers in `bootstrap/providers.php`:

```php
<?php

return [
    App\Providers\AppServiceProvider::class,
    Src\Billing\Infrastructure\Providers\BillingServiceProvider::class,
];
```

## Transactions

Define a shared transaction contract outside Domain:

```php
<?php

declare(strict_types=1);

namespace Src\Shared\Application\Contracts;

interface TransactionManager
{
    /**
     * @template TReturn
     *
     * @param callable(): TReturn $callback
     * @return TReturn
     */
    public function run(callable $callback): mixed;
}
```

Implement it with Laravel in Infrastructure:

```php
<?php

declare(strict_types=1);

namespace Src\Shared\Infrastructure\Database;

use Illuminate\Support\Facades\DB;
use Src\Shared\Application\Contracts\TransactionManager;

final readonly class LaravelTransactionManager implements TransactionManager
{
    public function run(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}
```

Use the contract in Actions that need atomic writes. Avoid DDL or statements that can cause implicit commits inside transactions.

## Repositories

Place repository interfaces in Domain:

```php
<?php

declare(strict_types=1);

namespace Src\Billing\Domain\Contracts;

use Src\Billing\Domain\Models\Invoice;

interface InvoiceRepository
{
    public function save(Invoice $invoice): void;
}
```

Place Eloquent implementations in Infrastructure:

```php
<?php

declare(strict_types=1);

namespace Src\Billing\Infrastructure\Persistence\Eloquent\Repositories;

use Src\Billing\Domain\Contracts\InvoiceRepository;
use Src\Billing\Domain\Models\Invoice;

final class EloquentInvoiceRepository implements InvoiceRepository
{
    public function save(Invoice $invoice): void
    {
        // Map the domain object to Eloquent persistence.
    }
}
```

## DTOs

Pure PHP DTO:

```php
<?php

declare(strict_types=1);

namespace Src\Billing\Application\Data;

final readonly class CreateInvoiceData
{
    public function __construct(
        public string $customerId,
        public int $amountCents,
        public string $currency,
    ) {}
}
```

`spatie/laravel-data` DTO when the package is useful:

```php
<?php

declare(strict_types=1);

namespace Src\Billing\Application\Data;

use Spatie\LaravelData\Data;

final class CreateInvoiceData extends Data
{
    public function __construct(
        public string $customerId,
        public int $amountCents,
        public string $currency,
    ) {}
}
```

## Actions

```php
<?php

declare(strict_types=1);

namespace Src\Billing\Application\Actions;

use Src\Billing\Application\Data\CreateInvoiceData;
use Src\Billing\Domain\Contracts\InvoiceRepository;
use Src\Shared\Application\Contracts\TransactionManager;

final readonly class CreateInvoice
{
    public function __construct(
        private InvoiceRepository $invoices,
        private TransactionManager $transactions,
    ) {}

    public function handle(CreateInvoiceData $data): void
    {
        $this->transactions->run(function () use ($data): void {
            // Coordinate the use case and persist through the contract.
        });
    }
}
```

## HTTP Entry Points

Controllers are resolved by Laravel's container, so they may inject Application Actions directly.

```php
<?php

declare(strict_types=1);

namespace Src\Billing\Presentation\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Src\Billing\Application\Actions\CreateInvoice;
use Src\Billing\Application\Data\CreateInvoiceData;
use Src\Billing\Presentation\Http\Requests\CreateInvoiceRequest;

final readonly class CreateInvoiceController
{
    public function __construct(
        private CreateInvoice $createInvoice,
    ) {}

    public function __invoke(CreateInvoiceRequest $request): JsonResponse
    {
        $this->createInvoice->handle(new CreateInvoiceData(...$request->validated()));

        return response()->json(status: 201);
    }
}
```

If `spatie/laravel-data` owns validation for the endpoint, create the Data object through its factory method instead of duplicating Form Request rules.

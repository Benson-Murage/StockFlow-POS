<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Contracts\ContactRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\PurchaseRepositoryInterface;
use App\Repositories\Contracts\SaleRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\EloquentContactRepository;
use App\Repositories\EloquentInventoryRepository;
use App\Repositories\EloquentProductRepository;
use App\Repositories\EloquentPurchaseRepository;
use App\Repositories\EloquentSaleRepository;
use App\Repositories\EloquentUserRepository;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * The repository bindings to register.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        SaleRepositoryInterface::class => EloquentSaleRepository::class,
        PurchaseRepositoryInterface::class => EloquentPurchaseRepository::class,
        ProductRepositoryInterface::class => EloquentProductRepository::class,
        InventoryRepositoryInterface::class => EloquentInventoryRepository::class,
        ContactRepositoryInterface::class => EloquentContactRepository::class,
        UserRepositoryInterface::class => EloquentUserRepository::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, class-string>
     */
    public function provides(): array
    {
        return array_keys($this->bindings);
    }
}

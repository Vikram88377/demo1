<?php

namespace App\Providers;

use App\Contracts\ProductRepositoryInterface;
use App\Repositories\ProductRepository;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use App\Contracts\CartRepositoryInterface;
use App\Contracts\OrderRepositoryInterface;
use App\Repositories\OrderRepository;
use App\Repositories\CartRepository;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            ProductRepositoryInterface::class,
            ProductRepository::class
        );

         $this->app->bind(
        CartRepositoryInterface::class,
        CartRepository::class
    );

            $this->app->bind(
        OrderRepositoryInterface::class,
        OrderRepository::class
    );

    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
    }
}
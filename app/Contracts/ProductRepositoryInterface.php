<?php

namespace App\Contracts;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    public function getActiveProducts(
        ?string $search = null,
        int $perPage = 12
    ): LengthAwarePaginator;

    public function findActiveById(int $id): Product;

    public function findActiveBySlug(string $slug): Product;
}
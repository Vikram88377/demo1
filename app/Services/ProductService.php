<?php

namespace App\Services;

use App\Contracts\ProductRepositoryInterface;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function getProducts(
        ?string $search = null,
        int $perPage = 12
    ): LengthAwarePaginator {
        $perPage = min(max($perPage, 1), 50);

        return $this->productRepository->getActiveProducts(
            $search,
            $perPage
        );
    }

    public function getProductById(int $id): Product
    {
        return $this->productRepository->findActiveById($id);
    }

    public function getProductBySlug(string $slug): Product
    {
        return $this->productRepository->findActiveBySlug($slug);
    }
}
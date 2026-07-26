<?php

namespace App\Repositories;

use App\Contracts\ProductRepositoryInterface;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductRepository implements ProductRepositoryInterface
{
    public function getActiveProducts(
        ?string $search = null,
        int $perPage = 12
    ): LengthAwarePaginator {
        return Product::query()
            ->where('status', true)
            ->when($search, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('name', 'like', '%' . $search . '%')
                        ->orWhere(
                            'description',
                            'like',
                            '%' . $search . '%'
                        );
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findActiveById(int $id): Product
    {
        return Product::query()
            ->where('status', true)
            ->findOrFail($id);
    }

    public function findActiveBySlug(string $slug): Product
    {
        return Product::query()
            ->where('status', true)
            ->where('slug', $slug)
            ->firstOrFail();
    }
}
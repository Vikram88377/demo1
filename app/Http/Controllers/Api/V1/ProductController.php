<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Services\ProductService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {
    }

    public function index(Request $request)
    {
        $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:50',
            ],
        ]);

        $products = $this->productService->getProducts(
            $request->string('search')->toString() ?: null,
            $request->integer('per_page', 12)
        );

        return ProductResource::collection($products);
    }

    public function show(int $product)
    {
        $product = $this->productService->getProductById($product);

        return new ProductResource($product);
    }
}
<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ProductService;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {
    }

    public function show(string $slug): View
    {
        $product = $this->productService->getProductBySlug($slug);

        return view('store.products.show', compact('product'));
    }
}
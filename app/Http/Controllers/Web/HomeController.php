<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {
    }

    public function index(Request $request): View
    {
        $products = $this->productService->getProducts(
            $request->string('search')->toString() ?: null,
            8
        );

        return view('store.home', compact('products'));
    }
}
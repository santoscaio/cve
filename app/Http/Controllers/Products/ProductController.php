<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Service\Products\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(ProductService $products): View
    {
        return view('products.index', [
            'products' => $products->list(),
        ]);
    }

    public function create(): View
    {
        return view('products.form', [
            'product' => new Product(['active' => true, 'terms' => []]),
        ]);
    }

    public function store(ProductRequest $request, ProductService $products): RedirectResponse
    {
        $product = $products->create($request->validated());
        $status = $product->backfill_status === 'pending'
            ? 'Product saved. The 10-day search is queued and starts on the 10-minute cycle.'
            : 'Product saved.';

        return redirect()->route('products.index')->with('status', $status);
    }

    public function edit(Product $product): View
    {
        return view('products.form', [
            'product' => $product,
        ]);
    }

    public function update(ProductRequest $request, Product $product, ProductService $products): RedirectResponse
    {
        $products->update($product, $request->validated());

        return redirect()->route('products.index');
    }

    public function destroy(Request $request, Product $product, ProductService $products): RedirectResponse
    {
        $products->delete($product, (string) $request->input('name', ''));

        return redirect()->route('products.index')->with('status', 'Product deleted.');
    }
}

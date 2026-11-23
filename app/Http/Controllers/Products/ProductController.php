<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Service\Products\ProductService;
use Illuminate\Http\RedirectResponse;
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
            ? 'Produto registado. A procura dos últimos 30 dias entra na fila e começa no ciclo de 10 minutos.'
            : 'Produto registado.';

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

    public function destroy(Product $product, ProductService $products): RedirectResponse
    {
        $products->delete($product);

        return redirect()->route('products.index')->with('status', 'Produto excluído.');
    }
}

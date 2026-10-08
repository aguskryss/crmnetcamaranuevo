<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use SupportsDataTables;

    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $baseQuery = Product::query()->withCount('quotes')->orderBy('name');
            $filteredQuery = Product::query()
                ->withCount('quotes')
                ->when($request->search, function ($query, $search) {
                    $query->where(function ($inner) use ($search) {
                        $inner->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name');

            return $this->dataTableResponse($request, $baseQuery, $filteredQuery, [
                ['data' => 'name', 'name' => 'name', 'orderable' => true],
                ['data' => 'sku', 'name' => 'sku', 'orderable' => true],
                ['data' => 'category', 'name' => 'category', 'orderable' => true],
                ['data' => 'quotes_count', 'name' => 'quotes_count', 'orderable' => true],
                ['data' => 'status', 'orderable' => false],
                ['data' => 'actions', 'orderable' => false],
            ]);
        }

        $products = Product::query()
            ->withCount('quotes')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        return view('products.index', [
            'products' => $products,
            'newProduct' => new Product(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        Product::create($this->validatedData($request));

        return redirect()->route('products.index')->with('success', 'Producto creado.');
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validatedData($request));

        return redirect()->route('products.index')->with('success', 'Producto actualizado.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Producto eliminado.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}

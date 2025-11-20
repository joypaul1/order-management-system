<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Actions\CreateOrUpdateProductAction;
use App\Modules\Catalog\Actions\ImportProductsFromCsvAction;
use App\Modules\Catalog\Actions\SearchProductsAction;
use App\Modules\Catalog\Repositories\ProductRepositoryInterface;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        protected ProductRepositoryInterface $products,
        protected CreateOrUpdateProductAction $createOrUpdateProductAction
    ) {
    }

    public function index(Request $request)
    {
        $products = $this->products->paginate($request->all(), 15);
        return response()->json($products);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'variants' => 'nullable|array',
        ]);

        $product = $this->createOrUpdateProductAction->execute($validated);

        return response()->json($product, 201);
    }
    public function show(int $id)
    {
        $product = $this->products->findById($id);
        return response()->json($product);
    }

    public function update(Request $request, int $id)
    {
        $product = $this->products->findById($id);

        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'base_price' => 'sometimes|numeric|min:0',
            'variants' => 'nullable|array',
        ]);

        $product = $this->createOrUpdateProductAction->execute($validated, $product);

        return response()->json($product);
    }

    public function destroy(int $id)
    {
        $product = $this->products->findById($id);
        $this->products->delete($product);

        return response()->json(['message' => 'Deleted']);
    }
    public function toggleActive(int $id)
    {
        $product = $this->products->findById($id);
        $product->is_active = !$product->is_active;
        $product->save();

        return response()->json($product);
    }


    public function search(Request $request, SearchProductsAction $action)
    {
        $products = $action->execute($request->all(), 15);
        return response()->json($products);
    }

    public function import(Request $request, ImportProductsFromCsvAction $action)
    {
        $data = $request->validate([
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $count = $action->execute($data['file']);

        return response()->json([
            'message' => "Imported {$count} products.",
        ]);
    }

}

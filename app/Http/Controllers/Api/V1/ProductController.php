<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IndexFilterRequest;
use App\Http\Requests\Api\ProductSearchRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;

class ProductController extends Controller
{
    use ApiResponses;

    public function index(IndexFilterRequest $request)
    {
        $this->authorize('products.view');

        $products = Product::with(['tax', 'variants'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term));
            })
            ->when($request->syncDate(), fn ($query, $date) => $query->where('updated_at', '>=', $date))
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->paginated($products, ProductResource::class);
    }

    public function show(Product $product)
    {
        $this->authorize('products.view');

        return $this->ok(new ProductResource($product->load(['tax', 'variants'])));
    }

    public function search(ProductSearchRequest $request)
    {
        $term = '%'.$request->string('q')->toString().'%';

        return $this->ok(ProductResource::collection(Product::with('tax')
            ->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term))
            ->limit($request->integer('per_page', 25))
            ->get()));
    }

    public function barcode(string $barcode)
    {
        $this->authorize('products.view');

        return $this->ok(new ProductResource(Product::with('tax')->where('barcode', $barcode)->firstOrFail()));
    }
}

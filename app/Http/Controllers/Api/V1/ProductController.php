<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * Menampilkan katalog produk dengan filter dan pagination.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => [
                'nullable',
                'numeric',
                'min:0',
                'gte:min_price',
            ],
            'ready' => ['nullable', 'boolean'],
            'sort' => [
                'nullable',
                'in:price_asc,price_desc,name',
            ],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->with('category')
            ->active()
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q')->toString();

                $query->where(function ($sub) use ($keyword) {
                    $sub->where('name', 'like', "%{$keyword}%")
                        ->orWhere('sku', 'like', "%{$keyword}%");
                });
            })
            ->when(
                $request->filled('category'),
                fn ($query) => $query->where(
                    'category_id',
                    $request->integer('category')
                )
            )
            ->when(
                $request->filled('min_price'),
                fn ($query) => $query->where(
                    'price',
                    '>=',
                    $request->input('min_price')
                )
            )
            ->when(
                $request->filled('max_price'),
                fn ($query) => $query->where(
                    'price',
                    '<=',
                    $request->input('max_price')
                )
            )
            ->when(
                $request->boolean('ready'),
                fn ($query) => $query->where('stock', '>', 0)
            );

        match ($request->input('sort')) {
            'price_asc' => $products->orderBy('price'),
            'price_desc' => $products->orderByDesc('price'),
            'name' => $products->orderBy('name'),
            default => $products->latest(),
        };

        $perPage = min(
            max($request->integer('per_page', 12), 1),
            100
        );

        return ProductResource::collection(
            $products->paginate($perPage)->withQueryString()
        );
    }

    /**
     * Menampilkan detail produk berdasarkan slug.
     */
    public function show(string $slug): ProductResource
    {
        $product = Product::query()
            ->active()
            ->with('category')
            ->where('slug', $slug)
            ->firstOrFail();

        return new ProductResource($product);
    }

    /**
     * Menampilkan seluruh kategori.
     */
    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Menampilkan layanan ekspedisi yang aktif.
     */
    public function shippingServices(): JsonResponse
    {
        return response()->json([
            'data' => ShippingService::query()
                ->where('is_active', true)
                ->orderBy('courier')
                ->orderBy('service')
                ->get([
                    'id',
                    'courier',
                    'service',
                    'eta',
                    'cost',
                ]),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use PDOException;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        try {
            $products = Product::query()
                ->when($search, function ($query, $search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', '%' . $search . '%')
                            ->orWhere('sku', 'like', '%' . $search . '%');
                    });
                })
                ->latest()
                ->paginate(12)
                ->withQueryString();
        } catch (QueryException | PDOException $e) {
            Log::error('Gagal memuat katalog produk', [
                'message' => $e->getMessage(),
            ]);

            $products = new LengthAwarePaginator(
                collect(),
                0,
                12,
                LengthAwarePaginator::resolveCurrentPage(),
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
        }

        return view('shop.index', compact('products', 'search'));
    }
}

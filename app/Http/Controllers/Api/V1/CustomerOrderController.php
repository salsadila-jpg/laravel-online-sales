<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class CustomerOrderController extends Controller
{
    /**
     * Menampilkan daftar pesanan milik pelanggan yang login.
     */
    public function index()
    {
        $orders = Order::where('user_id', auth()->id())
            ->latest('created_at')
            ->paginate(10);

        return response()->json($orders);
    }

    /**
     * Menampilkan detail pesanan milik pelanggan yang login.
     */
    public function show(Order $order)
    {
        // Pastikan pelanggan hanya dapat melihat pesanan miliknya.
        if ($order->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        $order->load('items');

        return response()->json([
            'data' => $order,
        ]);
    }
}

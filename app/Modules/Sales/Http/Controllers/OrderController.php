<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Actions\CreateOrderAction;
use App\Modules\Sales\Actions\UpdateOrderStatusAction;
use App\Modules\Sales\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Order::with('items');

        // Customers: only own
        if ($user->hasRole('customer')) {
            $query->where('user_id', $user->id);
        }

        // Admin/vendor: can see all; vendor filter logic add later if needed

        $orders = $query->orderByDesc('id')->paginate(15);

        return response()->json($orders);
    }

    public function show(int $id)
    {
        $user = Auth::user();

        // Customers get 404 for someone else's order, so IDs reveal nothing
        $order = Order::with('items')
            ->when($user->hasRole('customer'), fn ($query) => $query->where('user_id', $user->id))
            ->findOrFail($id);

        return response()->json($order);
    }

    public function store(Request $request, CreateOrderAction $action)
    {
        $data = $request->validate([
            'items'                   => 'required|array|min:1',
            'items.*.product_id'      => 'required|integer|exists:products,id',
            'items.*.product_variant_id' => 'required|integer|exists:product_variants,id',
            'items.*.quantity'        => 'required|integer|min:1',
        ]);

        $order = $action->execute($data);

        return response()->json($order, 201);
    }

    public function updateStatus(int $id, Request $request, UpdateOrderStatusAction $action)
    {
        $order = Order::with('items.variant')->findOrFail($id);

        $data = $request->validate([
            'status' => 'required|string|in:pending,processing,shipped,delivered,cancelled',
        ]);

        $order = $action->execute($order, $data['status']);

        return response()->json($order);
    }
}

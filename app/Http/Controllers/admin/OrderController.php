<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;


class OrderController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $status = $request->query('status', 'all');

        $query = Order::with(['user', 'orderItems'])->latest();
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        $orders = $query->paginate(15)->withQueryString();

        $counts = [
            'all'        => Order::count(),
            'pending'    => Order::where('status', 'pending')->count(),
            'processing' => Order::where('status', 'processing')->count(),
            'completed'  => Order::where('status', 'completed')->count(),
            'cancelled'  => Order::where('status', 'cancelled')->count(),
        ];

        return view('admin.orders.index', compact('orders', 'counts', 'status'));
    }
public function updateStatus(Request $request, $orderId)
{
    $request->validate([
        'status' => 'required|in:pending,processing,completed,cancelled',
    ]);

    $order = Order::findOrFail($orderId);
    $order->status = $request->status;
    $order->save();

    return redirect()->route('admin.orders.index')->with('success', 'Order status updated.');
}
public function destroy($orderId)
{
    try {
        $order = Order::findOrFail($orderId);
        $order->delete();

        return redirect()->route('admin.orders.index')->with('success', 'Order deleted successfully');
    } catch (\Exception $e) {
        Log::error('Failed to delete order: ' . $e->getMessage());
        return redirect()->route('admin.orders.index')->with('error', 'Failed to delete order');
    }
}
}

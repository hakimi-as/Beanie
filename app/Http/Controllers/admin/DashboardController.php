<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactForm;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalRevenue = Order::where('status', '!=', 'cancelled')->sum('total');
        $todayOrders  = Order::whereDate('created_at', today())->count();
        $lowStockCount = Product::where('quantity', '<', 5)->count();
        $unreadFeedback = ContactForm::where('is_read', false)->count();

        // Last 7 days order counts (keyed by date string Y-m-d)
        $raw = Order::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->groupBy('date')
            ->pluck('count', 'date');

        $weeklyData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $weeklyData[] = [
                'label' => now()->subDays($i)->format('D'),
                'count' => $raw[$date] ?? 0,
            ];
        }

        $pendingOrders = Order::where('status', 'pending')
            ->with('user')
            ->latest()
            ->take(5)
            ->get();

        $topSellers = OrderItem::select('product_name', DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('product_name')
            ->orderByDesc('total_qty')
            ->take(4)
            ->get();

        return view('admin.dashboard', compact(
            'totalRevenue', 'todayOrders', 'lowStockCount', 'unreadFeedback',
            'weeklyData', 'pendingOrders', 'topSellers'
        ));
    }
}

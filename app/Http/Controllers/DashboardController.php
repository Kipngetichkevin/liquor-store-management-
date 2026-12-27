<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\CreditTransaction;
use App\Models\DailySheet;
use App\Models\DailySheetItem;
use App\Services\DailySheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Owner dashboard, built from the daily stock sheets.
     * Attendants go straight to their day instead.
     */
    public function index(Request $request)
    {
        if (auth()->user()->role === 'cashier') {
            return redirect()->route('daily-sheets.index');
        }
        if (auth()->user()->role === 'stock_keeper') {
            return redirect()->route('products.index');
        }

        $latest = DailySheet::max('sheet_date');
        $month = $request->filled('month')
            ? Carbon::parse($request->month . '-01')
            : ($latest ? Carbon::parse($latest)->startOfMonth() : now()->startOfMonth());

        $closed = DailySheet::where('status', DailySheet::STATUS_CLOSED)
            ->whereYear('sheet_date', $month->year)
            ->whereMonth('sheet_date', $month->month)
            ->orderBy('sheet_date')
            ->get();

        $sales = (float) $closed->sum('total_sales');
        $grossProfit = (float) $closed->sum('gross_profit');
        $expenses = (float) $closed->sum('expenses_total');
        $kpis = [
            'sales' => $sales,
            'gross_profit' => $grossProfit,
            'expenses' => $expenses,
            'net_profit' => $grossProfit - $expenses,
            'margin' => $sales > 0 ? round($grossProfit / $sales * 100, 1) : 0,
            'shortage' => (float) $closed->where('shortage', '>', 0)->sum('shortage'),
            'short_days' => $closed->where('shortage', '>', 0)->count(),
            'days' => $closed->count(),
            'avg_day' => $closed->count() ? $sales / $closed->count() : 0,
            'best_day' => $closed->sortByDesc('total_sales')->first(),
        ];

        $chart = $closed->map(fn ($s) => [
            'label' => $s->sheet_date->format('d'),
            'date' => $s->sheet_date->format('D d M'),
            'sales' => (float) $s->total_sales,
            'profit' => (float) $s->gross_profit,
            'shortage' => (float) $s->shortage,
        ])->values();

        $topProducts = DailySheetItem::query()
            ->join('daily_sheets', 'daily_sheets.id', '=', 'daily_sheet_items.daily_sheet_id')
            ->join('products', 'products.id', '=', 'daily_sheet_items.product_id')
            ->whereIn('daily_sheet_items.daily_sheet_id', $closed->pluck('id'))
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.name, SUM(daily_sheet_items.sold_qty) as qty, SUM(daily_sheet_items.amount) as revenue, SUM(daily_sheet_items.profit) as profit')
            ->orderByDesc('revenue')
            ->limit(8)
            ->get();

        $byCategory = DailySheetItem::query()
            ->join('products', 'products.id', '=', 'daily_sheet_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('daily_sheet_items.daily_sheet_id', $closed->pluck('id'))
            ->groupBy('categories.name')
            ->selectRaw("COALESCE(categories.name, 'Other') as name, SUM(daily_sheet_items.amount) as revenue")
            ->orderByDesc('revenue')
            ->get();

        // Items that are selling but running low
        $soldIds = DailySheetItem::whereIn('daily_sheet_id', $closed->pluck('id'))->where('sold_qty', '>', 0)->pluck('product_id')->unique();
        $lowStock = Product::whereIn('id', $soldIds)
            ->where('stock_quantity', '<=', 2)
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'stock_quantity', 'price']);

        $openSheet = DailySheet::with('attendant')->where('status', DailySheet::STATUS_OPEN)->orderBy('sheet_date')->first();
        $recentDays = DailySheet::with('attendant')->where('status', DailySheet::STATUS_CLOSED)->orderByDesc('sheet_date')->limit(6)->get();

        $debts = CreditTransaction::selectRaw("SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END) as balance")->value('balance') ?? 0;
        $stockValue = (float) Product::where('stock_quantity', '>', 0)->selectRaw('SUM(stock_quantity * cost_price) as v')->value('v');

        return view('pages.dashboard.owner', [
            'month' => $month,
            'kpis' => $kpis,
            'chart' => $chart,
            'topProducts' => $topProducts,
            'byCategory' => $byCategory,
            'lowStock' => $lowStock,
            'openSheet' => $openSheet,
            'recentDays' => $recentDays,
            'debts' => (float) $debts,
            'stockValue' => $stockValue,
            'missingDays' => app(DailySheetService::class)->missingDates()->count(),
        ]);
    }

    /** The original POS dashboard (kept for reference). */
    public function legacyIndex()
    {
        try {
            $totalProducts = Product::count();
            $totalCategories = Category::count();
            $activeProducts = Product::where('status', 'active')->count();
            
            $productsByCategory = Category::withCount('products')->get();
            
            $recentProducts = Product::with('category')->latest()->take(5)->get();
            $recentCategories = Category::latest()->take(5)->get();
            
            $today = Carbon::today();
            $todaySales = Sale::whereDate('created_at', $today)->count();
            $todayRevenue = Sale::whereDate('created_at', $today)->sum('total_amount');
            
            $weeklySales = Sale::select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as count'),
                    DB::raw('SUM(total_amount) as revenue')
                )
                ->whereBetween('created_at', [
                    Carbon::now()->startOfWeek(Carbon::MONDAY), 
                    Carbon::now()->endOfWeek(Carbon::SUNDAY)
                ])
                ->groupBy('date')
                ->orderBy('date')
                ->get();
            
            $lowStockItems = Product::whereColumn('stock_quantity', '<=', 'min_stock_level')
                ->with('category')
                ->limit(5)
                ->get();
            $totalLowStock = Product::whereColumn('stock_quantity', '<=', 'min_stock_level')->count();
            
            $topProducts = SaleItem::select(
                    'product_id',
                    DB::raw('SUM(quantity) as total_quantity'),
                    DB::raw('SUM(subtotal) as total_revenue')
                )
                ->with('product')
                ->groupBy('product_id')
                ->orderBy('total_quantity', 'desc')
                ->limit(5)
                ->get();
            
            $categoryNames = $productsByCategory->pluck('name')->toArray();
            $categoryCounts = $productsByCategory->pluck('products_count')->toArray();
            
            $activities = $this->getRecentActivities($recentProducts, $recentCategories);
            
            $breadcrumbs = [
                ['title' => 'Dashboard', 'url' => route('dashboard')]
            ];
            
            return view('pages.dashboard.index', compact(
                'totalProducts',
                'totalCategories',
                'activeProducts',
                'productsByCategory',
                'recentProducts',
                'recentCategories',
                'todaySales',
                'todayRevenue',
                'weeklySales',
                'lowStockItems',
                'totalLowStock',
                'topProducts',
                'categoryNames',
                'categoryCounts',
                'activities',
                'breadcrumbs'
            ));
            
        } catch (\Exception $e) {
            \Log::error('Dashboard Error: ' . $e->getMessage());
            return view('pages.dashboard.index', [
                'totalProducts' => 0,
                'totalCategories' => 0,
                'activeProducts' => 0,
                'todaySales' => 0,
                'todayRevenue' => 0,
                'totalLowStock' => 0,
                'categoryNames' => [],
                'categoryCounts' => [],
                'activities' => [],
                'weeklySales' => [],
                'topProducts' => [],
                'breadcrumbs' => [['title' => 'Dashboard', 'url' => route('dashboard')]]
            ]);
        }
    }

    private function getRecentActivities($recentProducts, $recentCategories)
    {
        $activities = [];
        
        foreach ($recentProducts as $product) {
            $activities[] = [
                'type' => 'product',
                'action' => 'added',
                'title' => $product->name,
                'subtitle' => $product->category->name ?? 'Uncategorized',
                'time' => $product->created_at->diffForHumans(),
                'icon' => 'fas fa-wine-bottle',
                'color' => 'text-blue-600 bg-blue-100'
            ];
        }
        
        foreach ($recentCategories as $category) {
            $activities[] = [
                'type' => 'category',
                'action' => 'created',
                'title' => $category->name,
                'subtitle' => 'Category',
                'time' => $category->created_at->diffForHumans(),
                'icon' => 'fas fa-tag',
                'color' => 'text-green-600 bg-green-100'
            ];
        }
        
        usort($activities, function($a, $b) {
            return strtotime($b['time']) - strtotime($a['time']);
        });
        
        return array_slice($activities, 0, 8);
    }

    public function getStats()
    {
        try {
            $today = Carbon::today();
            
            $stats = [
                'totalProducts' => Product::count(),
                'totalCategories' => Category::count(),
                'activeProducts' => Product::where('status', 'active')->count(),
                'todaySales' => Sale::whereDate('created_at', $today)->count(),
                'todayRevenue' => Sale::whereDate('created_at', $today)->sum('total_amount'),
                'lowStockItems' => Product::whereColumn('stock_quantity', '<=', 'min_stock_level')->count(),
            ];
            
            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Dashboard Stats Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'data' => [
                    'totalProducts' => 0,
                    'totalCategories' => 0,
                    'activeProducts' => 0,
                    'todaySales' => 0,
                    'todayRevenue' => 0,
                    'lowStockItems' => 0,
                ]
            ]);
        }
    }

    public function getChartData()
    {
        try {
            $productsByCategory = Category::withCount('products')->get();
            
            $weeklySales = Sale::select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('SUM(total_amount) as revenue')
                )
                ->whereBetween('created_at', [
                    Carbon::now()->startOfWeek(Carbon::MONDAY), 
                    Carbon::now()->endOfWeek(Carbon::SUNDAY)
                ])
                ->groupBy('date')
                ->orderBy('date')
                ->get();
            
            $topProducts = SaleItem::select(
                    'product_id',
                    DB::raw('SUM(quantity) as total_quantity'),
                    DB::raw('SUM(subtotal) as total_revenue')
                )
                ->with('product')
                ->groupBy('product_id')
                ->orderBy('total_quantity', 'desc')
                ->limit(5)
                ->get();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'categories' => [
                        'labels' => $productsByCategory->pluck('name'),
                        'data' => $productsByCategory->pluck('products_count')
                    ],
                    'weeklySales' => $weeklySales,
                    'topProducts' => $topProducts
                ]
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Chart Data Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'data' => []
            ]);
        }
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $kpis = Cache::remember('admin:dashboard_kpis_v2', now()->addSeconds(15), static function (): array {
            $monthStart = now()->startOfMonth();
            $sixMonthsStart = Carbon::now()->startOfMonth()->subMonths(5)->toDateString();
            $monthlyTotals = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite'
                ? Sale::query()
                    ->where('status', 'paid')
                    ->where('sold_at', '>=', $sixMonthsStart)
                    ->get(['sold_at', 'total'])
                    ->groupBy(fn (Sale $s): string => $s->sold_at->format('Y-m'))
                    ->map(fn ($rows): float => (float) $rows->sum('total'))
                    ->all()
                : Sale::query()
                    ->where('status', 'paid')
                    ->where('sold_at', '>=', $sixMonthsStart)
                    ->selectRaw("DATE_FORMAT(sold_at, '%Y-%m') as ym, SUM(total) as total")
                    ->groupBy('ym')
                    ->pluck('total', 'ym')
                    ->all();

            $productKpis = Product::query()
                ->where('active', true)
                ->selectRaw('COUNT(*) as total_active, COALESCE(SUM(CASE WHEN stock <= low_stock_at THEN 1 ELSE 0 END), 0) as low_stock')
                ->first();

            $monthKpis = Sale::query()
                ->where('status', 'paid')
                ->whereDate('sold_at', '>=', $monthStart)
                ->selectRaw('COALESCE(SUM(total), 0) as revenue, COALESCE(SUM(total - quantity * unit_cost), 0) as profit')
                ->first();

            $monthlySales = [];
            foreach (range(5, 0) as $monthsAgo) {
                $month = Carbon::now()->locale('es')->startOfMonth()->subMonths($monthsAgo);
                $total = $monthlyTotals[$month->format('Y-m')] ?? 0;

                $monthlySales[] = [
                    'label' => ucfirst(rtrim($month->translatedFormat('M'), '.')),
                    'fullLabel' => ucfirst($month->translatedFormat('F Y')),
                    'total' => (float) $total,
                ];
            }

            return [
                'clientsCount' => Client::query()->count(),
                'productsCount' => (int) ($productKpis->total_active ?? 0),
                'suppliersCount' => Supplier::query()->count(),
                'lowStockCount' => (int) ($productKpis->low_stock ?? 0),
                'monthRevenue' => (float) ($monthKpis->revenue ?? 0),
                'monthProfit' => (float) ($monthKpis->profit ?? 0),
                'monthPurchases' => (float) SupplierPurchase::query()->whereDate('purchased_at', '>=', $monthStart)->sum('total'),
                'monthlySales' => $monthlySales,
            ];
        });

        return view('admin.dashboard', [
            'clientsCount' => $kpis['clientsCount'],
            'productsCount' => $kpis['productsCount'],
            'suppliersCount' => $kpis['suppliersCount'],
            'lowStockCount' => $kpis['lowStockCount'],
            'lowStockProducts' => Product::query()->where('active', true)->whereColumn('stock', '<=', 'low_stock_at')->orderBy('stock')->limit(4)->get(),
            'monthRevenue' => $kpis['monthRevenue'],
            'monthProfit' => $kpis['monthProfit'],
            'recentSales' => Sale::query()->with(['product:id,name,unit', 'client:id,name'])->latest('sold_at')->latest()->limit(6)->get(),
            'topProducts' => Product::query()->withSum(['sales as revenue' => fn ($query) => $query->where('status', 'paid')], 'total')
                ->withSum(['sales as units_sold' => fn ($query) => $query->where('status', 'paid')], 'quantity')
                ->orderByDesc('units_sold')->limit(5)->get(),
            'topClients' => Client::query()->withSum(['sales as revenue' => fn ($query) => $query->where('status', 'paid')], 'total')
                ->whereHas('sales', fn ($query) => $query->where('status', 'paid'))
                ->orderByDesc('revenue')->limit(3)->get(),
            'monthlySales' => collect($kpis['monthlySales']),
            'recentContacts' => ContactSubmission::query()->where('status', 'new')->latest()->limit(3)->get(),
            'monthPurchases' => $kpis['monthPurchases'],
        ]);
    }
}

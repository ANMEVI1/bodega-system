<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\InputGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class InventoryController extends Controller
{
    /**
     * Módulo de Inventario: Vista de control de existencias, semáforos de stock y valuación de almacén.
     * Consulta el inventario sin modificar los datos maestros del producto.
     */
    public function index(Request $request): View
    {
        $stockFilter = $request->string('stock_status')->trim()->value();

        $query = Product::query()
            ->with('categoryRelation')
            ->withSum(['sales as units_sold' => fn ($q) => $q->where('status', 'paid')], 'quantity')
            ->when($request->string('q')->trim()->value(), function ($q, $term) {
                $escaped = InputGuard::escapeLike($term);
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$escaped}%")
                    ->orWhere('sku', 'like', "%{$escaped}%")
                    ->orWhere('category', 'like', "%{$escaped}%"));
            })
            ->when($request->string('category')->trim()->value(), fn ($q, $cat) => $q->where('category', $cat))
            ->when($request->has('active') && $request->input('active') !== '', fn ($q) => $q->where('active', $request->boolean('active')));

        if ($stockFilter === 'low') {
            $query->where('active', true)->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_at');
        } elseif ($stockFilter === 'out') {
            $query->where('active', true)->where('stock', '<=', 0);
        } elseif ($stockFilter === 'in_stock') {
            $query->where('active', true)->whereColumn('stock', '>', 'low_stock_at');
        }

        $products = $query->orderBy('stock', 'asc')->paginate(15)->withQueryString();

        $categoryList = collect(Cache::remember('catalog:category_filter_names_v2', now()->addSeconds(30), static function (): array {
            return Category::where('active', true)->orderBy('name')->pluck('name')
                ->merge(Product::query()->distinct()->pluck('category'))
                ->filter()->unique()->values()->all();
        }));

        $kpi = Product::query()
            ->where('active', true)
            ->selectRaw('COALESCE(SUM(stock), 0) as total_units, COALESCE(SUM(CASE WHEN stock > 0 AND stock <= low_stock_at THEN 1 ELSE 0 END), 0) as low_stock, COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock, COALESCE(SUM(stock * cost), 0) as total_cost')
            ->first();

        return view('admin.inventory.index', [
            'products' => $products,
            'categories' => $categoryList,
            'totalUnitsInStock' => (float) ($kpi->total_units ?? 0),
            'lowStockCount' => (int) ($kpi->low_stock ?? 0),
            'outOfStockCount' => (int) ($kpi->out_of_stock ?? 0),
            'totalInventoryCost' => (float) ($kpi->total_cost ?? 0),
        ]);
    }
}

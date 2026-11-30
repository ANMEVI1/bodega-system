<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Support\InputGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $period = $request->string('period')->trim()->value();
        $status = $request->string('status')->trim()->value();
        $search = $request->string('q')->trim()->value();

        $sales = Sale::query()->with(['product', 'client'])
            ->when($period === 'quarter', fn ($query) => $query->whereDate('sold_at', '>=', now()->startOfQuarter()))
            ->when($period === 'month', fn ($query) => $query->whereDate('sold_at', '>=', now()->startOfMonth()))
            ->when(in_array($status, ['paid', 'pending'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $escaped = InputGuard::escapeLike($search);
                $query->where(function ($sub) use ($escaped): void {
                    $sub->where('reference', 'like', "%{$escaped}%")
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$escaped}%"))
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$escaped}%"));
                });
            })
            ->latest('sold_at')->latest()->paginate(15)->withQueryString();

        $monthStartDate = now()->startOfMonth()->toDateString();
        $quarterStartDate = now()->startOfQuarter()->toDateString();
        $salesKpis = Sale::query()
            ->where('status', 'paid')
            ->whereDate('sold_at', '>=', $quarterStartDate)
            ->selectRaw(
                'COALESCE(SUM(total), 0) as quarter_revenue, COALESCE(SUM(CASE WHEN DATE(sold_at) >= ? THEN total ELSE 0 END), 0) as month_revenue, COALESCE(SUM(CASE WHEN DATE(sold_at) >= ? THEN total - quantity * unit_cost ELSE 0 END), 0) as month_profit',
                [$monthStartDate, $monthStartDate]
            )
            ->first();

        return view('admin.sales.index', [
            'sales' => $sales,
            'products' => Product::query()->where('active', true)->orderBy('name')->get(['id', 'name', 'selling_price', 'cost', 'unit_expense', 'stock', 'unit']),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'monthRevenue' => (float) ($salesKpis->month_revenue ?? 0),
            'monthProfit' => (float) ($salesKpis->month_profit ?? 0),
            'quarterRevenue' => (float) ($salesKpis->quarter_revenue ?? 0),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'sold_at' => ['required', 'date'],
            'status' => ['required', 'in:paid,pending'],
        ]);

        DB::transaction(function () use ($data): void {
            $product = Product::query()->lockForUpdate()->findOrFail($data['product_id']);
            $quantity = (float) $data['quantity'];
            abort_unless($product->active, 422, 'El producto está inactivo.');
            abort_if((float) $product->stock < $quantity, 422, 'No hay suficiente inventario para esta venta.');
            $unitPrice = isset($data['unit_price']) && $data['unit_price'] !== '' ? (float) $data['unit_price'] : (float) $product->selling_price;
            Sale::query()->create([
                'reference' => 'NV-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'product_id' => $product->id,
                'client_id' => $data['client_id'] ?? null,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'unit_cost' => (float) $product->cost + (float) $product->unit_expense,
                'total' => round($unitPrice * $quantity, 2),
                'sold_at' => $data['sold_at'],
                'status' => $data['status'],
            ]);
            $product->decrement('stock', $quantity);
            Cache::forget('admin:nav_badges_v1');
            Cache::forget('site:home_payload_v2');
            Cache::forget('admin:dashboard_kpis_v2');
        });

        return redirect()->route('admin.sales.index')->with('success', 'Venta registrada y stock actualizado.');
    }
}

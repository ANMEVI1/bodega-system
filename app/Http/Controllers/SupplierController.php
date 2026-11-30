<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierPurchase;
use App\Support\InputGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $schemaInfo = $this->supplierSchemaInfo();
        $hasStatus = in_array('status', $schemaInfo['columns'], true);
        $hasTaxId = in_array('tax_id', $schemaInfo['columns'], true);
        $hasAddress = in_array('address', $schemaInfo['columns'], true);
        $hasPaymentTerms = in_array('payment_terms', $schemaInfo['columns'], true);

        $search = $request->string('q')->trim()->value();
        $escapedSearch = $search !== '' ? InputGuard::escapeLike($search) : '';
        $specialty = $request->string('specialty')->trim()->value();
        $status = $request->string('status')->trim()->value();
        $paymentTerms = $request->string('payment_terms')->trim()->value();
        $sort = $request->string('sort')->trim()->value() ?: 'name_asc';

        $query = Supplier::query()
            ->withSum('purchases', 'total')
            ->withSum('purchases', 'quantity')
            ->withCount('purchases')
            ->when($search !== '', function ($q) use ($escapedSearch, $hasTaxId, $hasAddress): void {
                $q->where(function ($sub) use ($escapedSearch, $hasTaxId, $hasAddress): void {
                    $sub->where('name', 'like', "%{$escapedSearch}%")
                        ->orWhere('contact_name', 'like', "%{$escapedSearch}%")
                        ->orWhere('specialty', 'like', "%{$escapedSearch}%")
                        ->orWhere('phone', 'like', "%{$escapedSearch}%")
                        ->orWhere('email', 'like', "%{$escapedSearch}%");

                    if ($hasTaxId) {
                        $sub->orWhere('tax_id', 'like', "%{$escapedSearch}%");
                    }
                    if ($hasAddress) {
                        $sub->orWhere('address', 'like', "%{$escapedSearch}%");
                    }
                });
            })
            ->when($specialty !== '', fn ($q) => $q->where('specialty', $specialty))
            ->when($hasStatus && in_array($status, array_keys(Supplier::STATUSES), true), fn ($q) => $q->where('status', $status))
            ->when($hasPaymentTerms && in_array($paymentTerms, array_keys(Supplier::PAYMENT_TERMS), true), fn ($q) => $q->where('payment_terms', $paymentTerms));

        match ($sort) {
            'spend_desc' => $query->orderByDesc('purchases_sum_total')->orderBy('name'),
            'orders_desc' => $query->orderByDesc('purchases_count')->orderBy('name'),
            'recent' => $query->latest('id'),
            default => $query->orderBy('name'),
        };

        $suppliers = $query->paginate(10)->withQueryString();

        // Estadísticas acumuladas por producto directamente desde supplier_purchases
        // sin consultar ni acoplarse al módulo Productos (en desarrollo por otro integrante).
        $supplierIds = $suppliers->getCollection()->pluck('id');
        $productStatsBySupplier = $this->aggregateProductStats($supplierIds, $schemaInfo['has_purchases']);

        $suppliers->getCollection()->transform(function (Supplier $supplier) use ($productStatsBySupplier): Supplier {
            $stats = $productStatsBySupplier->get($supplier->id, collect());
            $supplierTotal = (float) ($supplier->purchases_sum_total ?? 0);

            $supplier->setAttribute('product_stats', $stats->map(function (object $row) use ($supplierTotal): array {
                $spent = (float) $row->total_spent;

                return [
                    'product_id' => (int) $row->product_id,
                    'product_code' => 'PRD-'.str_pad((string) $row->product_id, 3, '0', STR_PAD_LEFT),
                    'orders_count' => (int) $row->orders_count,
                    'total_quantity' => (float) $row->total_quantity,
                    'avg_unit_cost' => (float) $row->avg_unit_cost,
                    'total_spent' => $spent,
                    'last_purchased_at' => $row->last_purchased_at,
                    'share_percent' => $supplierTotal > 0 ? round(($spent / $supplierTotal) * 100, 1) : 0.0,
                ];
            }));

            return $supplier;
        });

        $supplierAggSql = $hasStatus
            ? "COUNT(*) as total_suppliers, COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) as active_suppliers, COUNT(DISTINCT NULLIF(specialty, '')) as specialties_count"
            : "COUNT(*) as total_suppliers, COUNT(*) as active_suppliers, COUNT(DISTINCT NULLIF(specialty, '')) as specialties_count";
        $supplierAgg = Supplier::query()->selectRaw($supplierAggSql)->first();

        $purchaseAgg = $schemaInfo['has_purchases']
            ? SupplierPurchase::query()->selectRaw('COALESCE(SUM(total), 0) as total_invested, COUNT(*) as total_orders, COUNT(DISTINCT product_id) as tracked_products')->first()
            : null;

        $portfolioStats = [
            'total_suppliers' => (int) ($supplierAgg->total_suppliers ?? 0),
            'active_suppliers' => (int) ($supplierAgg->active_suppliers ?? 0),
            'specialties_count' => (int) ($supplierAgg->specialties_count ?? 0),
            'total_invested' => (float) ($purchaseAgg->total_invested ?? 0),
            'total_orders' => (int) ($purchaseAgg->total_orders ?? 0),
            'tracked_products' => (int) ($purchaseAgg->tracked_products ?? 0),
        ];

        $specialties = Supplier::query()
            ->whereNotNull('specialty')
            ->where('specialty', '!=', '')
            ->distinct()
            ->orderBy('specialty')
            ->pluck('specialty');

        return view('admin.suppliers.index', [
            'suppliers' => $suppliers,
            'specialties' => $specialties,
            'portfolioStats' => $portfolioStats,
            'filters' => [
                'q' => $search,
                'specialty' => $specialty,
                'status' => $status,
                'payment_terms' => $paymentTerms,
                'sort' => $sort,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.suppliers.form', ['supplier' => new Supplier]);
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::query()->create($this->filteredAttributes($this->validated($request)));

        return redirect()->route('admin.suppliers.index')->with('success', 'Proveedor registrado en la cartera.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.suppliers.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->filteredAttributes($this->validated($request)));

        return redirect()->route('admin.suppliers.index')->with('success', 'Información del proveedor actualizada.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return back()->withErrors([
                'supplier' => 'Este proveedor tiene compras registradas en su historial. Cambia su estado a "En pausa" en lugar de eliminarlo.',
            ]);
        }

        $supplier->delete();

        return redirect()->route('admin.suppliers.index')->with('success', 'Proveedor eliminado de la cartera.');
    }

    private function supplierSchemaInfo(): array
    {
        return Cache::remember('schema:suppliers_info_v1', now()->addMinutes(5), function (): array {
            return [
                'columns' => Schema::getColumnListing('suppliers'),
                'has_purchases' => Schema::hasTable('supplier_purchases'),
            ];
        });
    }

    private function aggregateProductStats(Collection $supplierIds, bool $hasPurchases = true): Collection
    {
        if ($supplierIds->isEmpty() || ! $hasPurchases) {
            return collect();
        }

        return DB::table('supplier_purchases')
            ->select([
                'supplier_id',
                'product_id',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('COALESCE(SUM(quantity), 0) as total_quantity'),
                DB::raw('COALESCE(AVG(unit_cost), 0) as avg_unit_cost'),
                DB::raw('COALESCE(SUM(total), 0) as total_spent'),
                DB::raw('MAX(purchased_at) as last_purchased_at'),
            ])
            ->whereIn('supplier_id', $supplierIds->all())
            ->groupBy('supplier_id', 'product_id')
            ->orderByDesc('total_spent')
            ->get()
            ->groupBy('supplier_id');
    }

    private function filteredAttributes(array $data): array
    {
        $optionalColumns = ['tax_id', 'address', 'payment_terms', 'status', 'whatsapp_template'];
        $existingColumns = $this->supplierSchemaInfo()['columns'];

        foreach ($optionalColumns as $column) {
            if (! in_array($column, $existingColumns, true)) {
                unset($data[$column]);
            }
        }

        return $data;
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'tax_id' => ['nullable', 'string', 'max:32', 'regex:/\A[0-9A-Za-z\-]*\z/'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'specialty' => ['nullable', 'string', 'max:160'],
            'payment_terms' => ['nullable', Rule::in(array_keys(Supplier::PAYMENT_TERMS))],
            'status' => ['nullable', Rule::in(array_keys(Supplier::STATUSES))],
            'whatsapp_template' => ['nullable', Rule::in(array_keys(Supplier::WHATSAPP_TEMPLATES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['phone'] = (string) InputGuard::normalizePeruPhone($data['phone'], required: true, field: 'phone');

        return $data;
    }
}

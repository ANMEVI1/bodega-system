<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\InputGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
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

        $products = $query->orderBy('name')->paginate(12)->withQueryString();

        $categoryList = collect(Cache::remember('catalog:category_filter_names_v2', now()->addSeconds(30), static function (): array {
            return Category::where('active', true)->orderBy('name')->pluck('name')
                ->merge(Product::query()->distinct()->pluck('category'))
                ->filter()->unique()->values()->all();
        }));

        $kpi = Product::query()
            ->where('active', true)
            ->selectRaw('COUNT(*) as total_active, COALESCE(SUM(CASE WHEN stock > 0 AND stock <= low_stock_at THEN 1 ELSE 0 END), 0) as low_stock, COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock, COALESCE(SUM(stock * cost), 0) as total_cost')
            ->first();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categoryList,
            'totalActive' => (int) ($kpi->total_active ?? 0),
            'lowStockCount' => (int) ($kpi->low_stock ?? 0),
            'outOfStockCount' => (int) ($kpi->out_of_stock ?? 0),
            'totalInventoryCost' => (float) ($kpi->total_cost ?? 0),
        ]);
    }

    public function create(): View
    {
        $categories = Category::where('active', true)->orderBy('name')->get();

        return view('admin.products.form', [
            'product' => new Product(['active' => true, 'is_public' => false]),
            'categories' => $categories,
            'skuMap' => Product::nextSkusByCategory($categories),
            'nextSkuUrl' => route('admin.products.next_sku'),
        ]);
    }

    public function nextSku(Request $request): JsonResponse
    {
        $categoryId = $request->integer('category_id');
        $ignoreId = $request->integer('ignore_id') ?: null;

        $category = $categoryId > 0
            ? Category::query()->find($categoryId)
            : Category::query()->where('active', true)->orderBy('name')->first();

        $categoryName = $category?->name ?: trim((string) $request->input('category', 'Abarrotes')) ?: 'Abarrotes';
        $categorySlug = $category?->slug;

        $prefix = Product::resolveCategorySkuPrefix($categoryName, $categorySlug);
        $sku = Product::nextSkuForCategory($categoryName, $categorySlug, $ignoreId);

        return response()
            ->json([
                'category_id' => $category?->id,
                'category_name' => $categoryName,
                'prefix' => $prefix,
                'sku' => $sku,
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::query()->create($this->validated($request));

        return redirect()->route('admin.products.index')->with('success', "Producto «{$product->name}» registrado exitosamente.");
    }

    public function show(Product $product): View
    {
        $product->load(['categoryRelation', 'supplier']);

        $salesAgg = $product->sales()
            ->where('status', 'paid')
            ->selectRaw('COALESCE(SUM(quantity), 0) as units_sold, COALESCE(SUM(total), 0) as total_revenue')
            ->first();
        $unitsSold = (float) ($salesAgg->units_sold ?? 0);
        $totalRevenue = (float) ($salesAgg->total_revenue ?? 0);
        $unitCostTotal = (float) $product->cost + (float) $product->unit_expense;
        $unitProfit = (float) $product->selling_price - $unitCostTotal;
        $marginPercent = (float) $product->selling_price > 0 ? round(($unitProfit / (float) $product->selling_price) * 100, 1) : 0;
        $totalGrossProfit = $unitsSold * $unitProfit;

        $recentSales = $product->sales()->latest('sold_at')->limit(8)->get();
        $recentPurchases = $product->supplierPurchases()->with('supplier')->latest()->limit(5)->get();

        return view('admin.products.show', compact(
            'product',
            'unitsSold',
            'totalRevenue',
            'unitCostTotal',
            'unitProfit',
            'marginPercent',
            'totalGrossProfit',
            'recentSales',
            'recentPurchases'
        ));
    }

    public function edit(Product $product): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.form', [
            'product' => $product,
            'categories' => $categories,
            'skuMap' => Product::nextSkusByCategory($categories, $product->id),
            'nextSkuUrl' => route('admin.products.next_sku'),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('admin.products.index')->with('success', 'Inventario actualizado.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->sales()->exists() || $product->supplierPurchases()->exists()) {
            return back()->withErrors(['product' => 'Este producto ya tiene movimientos registrados (ventas o compras). Puedes desactivarlo en lugar de eliminarlo para conservar el historial.']);
        }
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Producto eliminado.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $normalizedSku = strtoupper(trim((string) $request->input('sku', '')));
        $request->merge(['sku' => $normalizedSku !== '' ? $normalizedSku : null]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'sku' => ['nullable', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($product)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:40'],
            'cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'unit_expense' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'margin' => ['required', 'numeric', 'min:0', 'max:95'],
            'stock' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'low_stock_at' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'active' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        // Synchronize category string & category_id
        $resolvedCategory = null;
        if (! empty($validated['category_id'])) {
            $resolvedCategory = Category::find($validated['category_id']);
            if ($resolvedCategory) {
                $validated['category'] = $resolvedCategory->name;
            }
        } elseif (! empty($validated['category'])) {
            $resolvedCategory = Category::where('name', $validated['category'])->first();
            if ($resolvedCategory) {
                $validated['category_id'] = $resolvedCategory->id;
            }
        } else {
            $validated['category'] = 'Abarrotes';
            $resolvedCategory = Category::where('name', 'Abarrotes')->first();
            if ($resolvedCategory) {
                $validated['category_id'] = $resolvedCategory->id;
            }
        }

        if (empty($validated['sku'])) {
            $validated['sku'] = Product::nextSkuForCategory(
                $validated['category'] ?? 'Abarrotes',
                $resolvedCategory?->slug,
                $product?->id
            );
        }

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $targetDir = public_path('images/products');
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $baseSlug = Str::slug((string) ($validated['sku'] ?? $validated['name'] ?? 'producto')) ?: 'producto';
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $filename = $baseSlug.'-'.Str::lower(Str::random(6)).'.'.$ext;
            $file->move($targetDir, $filename);
            $validated['image_path'] = 'images/products/'.$filename;
            Product::flushImageCache();
        } elseif ($request->boolean('remove_image')) {
            $validated['image_path'] = null;
            Product::flushImageCache();
        } elseif (! $product && ! empty($validated['sku'])) {
            $skuSlug = strtolower(preg_replace('/[^A-Za-z0-9\-]+/', '', (string) $validated['sku']));
            if ($skuSlug !== '' && is_file(public_path('images/products/'.$skuSlug.'.jpg'))) {
                $validated['image_path'] = 'images/products/'.$skuSlug.'.jpg';
            }
        }

        $cost = (float) $validated['cost'];
        $validated['unit_expense'] = (float) ($validated['unit_expense'] ?? 0);
        $margin = (float) $validated['margin'];
        $validated['selling_price'] = round(($cost + $validated['unit_expense']) / (1 - $margin / 100), 2);
        $validated['active'] = $request->boolean('active');
        $validated['is_public'] = $request->boolean('is_public'); // strictly defaults to false!
        unset($validated['margin'], $validated['image'], $validated['remove_image']);

        return $validated;
    }
}

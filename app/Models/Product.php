<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Product extends Model
{
    public const IMAGE_CACHE_KEY = 'products:existing_images_v1';

    /**
     * Prefijos SKU estandarizados por slug de categoría del catálogo.
     *
     * @var array<string, string>
     */
    public const CATEGORY_SKU_PREFIXES = [
        'abarrotes' => 'ABR',
        'lacteos' => 'LAC',
        'bebidas' => 'BEB',
        'panaderia' => 'PAN',
        'desayunos' => 'DES',
        'limpieza' => 'LIM',
        'snacks-y-golosinas' => 'SNK',
        'snacks' => 'SNK',
        'cuidado-personal' => 'CUI',
    ];

    protected $fillable = ['name', 'sku', 'image_path', 'category', 'category_id', 'unit', 'cost', 'unit_expense', 'selling_price', 'stock', 'low_stock_at', 'active', 'is_public'];

    protected function casts(): array
    {
        return ['cost' => 'decimal:2', 'unit_expense' => 'decimal:2', 'selling_price' => 'decimal:2', 'stock' => 'decimal:2', 'low_stock_at' => 'decimal:2', 'active' => 'boolean', 'is_public' => 'boolean'];
    }

    public static function flushImageCache(): void
    {
        Cache::forget(self::IMAGE_CACHE_KEY);
        if (app()->bound('products.existing_image_map')) {
            app()->forgetInstance('products.existing_image_map');
        }
    }

    /**
     * @return array<string, true>
     */
    private static function existingProductImages(): array
    {
        if (app()->bound('products.existing_image_map')) {
            return app('products.existing_image_map');
        }

        $map = Cache::remember(self::IMAGE_CACHE_KEY, now()->addSeconds(60), static function (): array {
            $dir = public_path('images/products');
            if (! is_dir($dir)) {
                return [];
            }

            $entries = @scandir($dir);
            if (! is_array($entries)) {
                return [];
            }

            $found = [];
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                if (is_file($dir.DIRECTORY_SEPARATOR.$entry)) {
                    $found['images/products/'.$entry] = true;
                }
            }

            return $found;
        });

        app()->instance('products.existing_image_map', $map);

        return $map;
    }

    public function getImageUrlAttribute(): string
    {
        $path = trim((string) ($this->image_path ?? ''));
        if ($path !== '' && ! str_contains($path, '..')) {
            $normalized = ltrim(str_replace('\\', '/', $path), '/');
            $known = self::existingProductImages();

            if (isset($known[$normalized])) {
                return asset($normalized);
            }

            if (is_file(public_path($normalized))) {
                $known[$normalized] = true;
                app()->instance('products.existing_image_map', $known);

                return asset($normalized);
            }
        }

        return asset('images/bodega-peru.jpg');
    }

    public function categoryRelation(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function supplierPurchases(): HasMany
    {
        return $this->hasMany(SupplierPurchase::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Resuelve el prefijo SKU estandarizado de 3 letras para una categoría.
     *
     * @param  array<string, string>|null  $dominantPrefixesByCategory
     */
    public static function resolveCategorySkuPrefix(
        ?string $categoryName,
        ?string $categorySlug = null,
        ?array $dominantPrefixesByCategory = null
    ): string {
        $normalizedSlug = Str::slug(trim((string) ($categorySlug ?: $categoryName)));
        if ($normalizedSlug !== '' && isset(self::CATEGORY_SKU_PREFIXES[$normalizedSlug])) {
            return self::CATEGORY_SKU_PREFIXES[$normalizedSlug];
        }

        $nameKey = mb_strtolower(trim((string) $categoryName), 'UTF-8');
        if ($nameKey !== '') {
            if ($dominantPrefixesByCategory !== null && isset($dominantPrefixesByCategory[$nameKey])) {
                return $dominantPrefixesByCategory[$nameKey];
            }

            if ($dominantPrefixesByCategory === null) {
                $existingSkus = self::query()
                    ->where('category', $categoryName)
                    ->whereNotNull('sku')
                    ->pluck('sku');

                $detected = self::detectDominantPrefix($existingSkus);
                if ($detected !== null) {
                    return $detected;
                }
            }
        }

        $ascii = strtoupper(Str::ascii((string) $categoryName));
        $words = array_values(array_filter(
            preg_split('/[^A-Z]+/', $ascii) ?: [],
            static fn (string $word): bool => $word !== '' && ! in_array($word, ['Y', 'DE', 'DEL', 'LA', 'LAS', 'EL', 'LOS', 'EN', 'PARA', 'CON'], true)
        ));

        $letters = preg_replace('/[^A-Z]/', '', $words[0] ?? $ascii) ?: '';
        $candidate = substr($letters, 0, 3);

        if (strlen($candidate) < 3 && count($words) > 1) {
            $joined = preg_replace('/[^A-Z]/', '', implode('', $words)) ?: '';
            $candidate = substr($joined, 0, 3);
        }

        if (strlen($candidate) < 3) {
            $candidate = str_pad($candidate ?: 'PRD', 3, 'X');
        }

        $reserved = array_values(array_unique(self::CATEGORY_SKU_PREFIXES));
        if (in_array($candidate, $reserved, true) && count($words) > 1) {
            $alt = substr($words[0], 0, 2).substr($words[1], 0, 1);
            if (strlen($alt) === 3 && ! in_array($alt, $reserved, true)) {
                $candidate = $alt;
            }
        }

        return $candidate;
    }

    /**
     * Genera el siguiente SKU correlativo libre (PREFIJO-NNN) para la categoría dada.
     */
    public static function nextSkuForCategory(
        ?string $categoryName,
        ?string $categorySlug = null,
        ?int $ignoreProductId = null
    ): string {
        $prefix = self::resolveCategorySkuPrefix($categoryName, $categorySlug);

        $existing = self::query()
            ->whereNotNull('sku')
            ->when($ignoreProductId !== null, fn ($q) => $q->where('id', '!=', $ignoreProductId))
            ->where('sku', 'like', $prefix.'-%')
            ->pluck('sku');

        $usedLookup = [];
        $maxNumber = 0;
        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)$/i';

        foreach ($existing as $sku) {
            $upper = strtoupper(trim((string) $sku));
            $usedLookup[$upper] = true;
            if (preg_match($pattern, $upper, $matches) === 1) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $next = $maxNumber + 1;
        do {
            $candidate = sprintf('%s-%03d', $prefix, $next);
            $next++;
        } while (
            isset($usedLookup[$candidate])
            || self::query()
                ->when($ignoreProductId !== null, fn ($q) => $q->where('id', '!=', $ignoreProductId))
                ->where('sku', $candidate)
                ->exists()
        );

        return $candidate;
    }

    /**
     * Calcula en una sola consulta el mapa de prefijos y próximo SKU libre por categoría.
     *
     * @param  Collection<int, Category>  $categories
     * @return array<int|string, array{prefix: string, next_sku: string, name: string}>
     */
    public static function nextSkusByCategory(Collection $categories, ?int $ignoreProductId = null): array
    {
        $rows = self::query()
            ->select(['id', 'category', 'sku'])
            ->whereNotNull('sku')
            ->where('sku', '!=', '')
            ->get();

        $skusByCategoryName = [];
        $maxByPrefix = [];
        $usedLookup = [];

        foreach ($rows as $row) {
            if ($ignoreProductId !== null && (int) $row->id === $ignoreProductId) {
                continue;
            }

            $upperSku = strtoupper(trim((string) $row->sku));
            if ($upperSku === '') {
                continue;
            }

            $usedLookup[$upperSku] = true;

            $catKey = mb_strtolower(trim((string) $row->category), 'UTF-8');
            if ($catKey !== '') {
                $skusByCategoryName[$catKey][] = $upperSku;
            }

            if (preg_match('/^([A-Z]{2,6})-(\d+)$/', $upperSku, $matches) === 1) {
                $pfx = $matches[1];
                $num = (int) $matches[2];
                if (! isset($maxByPrefix[$pfx]) || $num > $maxByPrefix[$pfx]) {
                    $maxByPrefix[$pfx] = $num;
                }
            }
        }

        $dominantPrefixes = [];
        foreach ($skusByCategoryName as $catKey => $skuList) {
            $detected = self::detectDominantPrefix(collect($skuList));
            if ($detected !== null) {
                $dominantPrefixes[$catKey] = $detected;
            }
        }

        $map = [];
        foreach ($categories as $category) {
            $prefix = self::resolveCategorySkuPrefix($category->name, $category->slug, $dominantPrefixes);
            $next = ($maxByPrefix[$prefix] ?? 0) + 1;
            do {
                $candidate = sprintf('%s-%03d', $prefix, $next);
                $next++;
            } while (isset($usedLookup[$candidate]));

            $map[(string) $category->id] = [
                'prefix' => $prefix,
                'next_sku' => $candidate,
                'name' => $category->name,
            ];
        }

        return $map;
    }

    /**
     * @param  Collection<int, mixed>  $skus
     */
    private static function detectDominantPrefix(Collection $skus): ?string
    {
        $counts = [];
        foreach ($skus as $sku) {
            $upper = strtoupper(trim((string) $sku));
            if (preg_match('/^([A-Z]{2,5})-(\d+)$/', $upper, $matches) === 1) {
                $pfx = $matches[1];
                $counts[$pfx] = ($counts[$pfx] ?? 0) + 1;
            }
        }

        if ($counts === []) {
            return null;
        }

        arsort($counts);

        return (string) array_key_first($counts);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContactSubmission;
use App\Models\Product;
use App\Models\SiteSection;
use App\Support\InputGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SiteController extends Controller
{
    public const HOME_CATALOG_PER_PAGE = 8;

    private function publicProducts(int $limit = 120): Collection
    {
        return Product::query()
            ->select(['id', 'sku', 'image_path', 'name', 'category', 'category_id', 'unit', 'selling_price', 'stock', 'low_stock_at'])
            ->where('active', true)
            ->where('is_public', true)
            ->where('stock', '>', 0)
            ->orderBy('category')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    private static function isValidDestination(?string $value): bool
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return true;
        }

        if (preg_match('/^#[A-Za-z][\w-]*$/', $trimmed) === 1 || preg_match('/^\/(?!\/)[^\s]*$/', $trimmed) === 1) {
            return true;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return in_array(strtolower((string) parse_url($trimmed, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    /**
     * Combina categorías activas del catálogo con categorías de productos públicos
     * para que toda categoría nueva aparezca al instante en la despensa web.
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, string>
     */
    private function publicCategories(Collection $products): array
    {
        return Category::query()
            ->where('active', true)
            ->orderBy('name')
            ->pluck('name')
            ->merge($products->pluck('category'))
            ->map(static fn ($name): string => trim((string) $name))
            ->filter()
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    public function home(Request $request): View
    {
        $cached = Cache::remember('site:home_payload_v2', now()->addSeconds(30), function (): array {
            $products = $this->publicProducts();
            $sections = SiteSection::resolved();

            return [
                'sections' => $sections->map(fn (SiteSection $section): array => $section->getAttributes())->all(),
                'products' => $products->map(fn (Product $product): array => $product->getAttributes())->all(),
                'categories' => $this->publicCategories($products),
            ];
        });

        $sections = collect($cached['sections'])->map(static function (array $attrs): SiteSection {
            $model = new SiteSection;
            $model->forceFill($attrs);
            $model->exists = isset($attrs['id']);

            return $model;
        });

        $products = collect($cached['products'])->map(static function (array $attrs): Product {
            $model = new Product;
            $model->forceFill($attrs);
            $model->exists = true;

            return $model;
        });

        $categories = collect($cached['categories']);
        $searchQuery = trim((string) $request->query('q', ''));
        $selectedCategory = trim((string) $request->query('cat', 'all'));
        if ($selectedCategory === '' || ($selectedCategory !== 'all' && ! $categories->contains($selectedCategory))) {
            $selectedCategory = 'all';
        }

        $filteredProducts = $products->filter(static function (Product $product) use ($searchQuery, $selectedCategory): bool {
            if ($selectedCategory !== 'all' && $product->category !== $selectedCategory) {
                return false;
            }

            if ($searchQuery === '') {
                return true;
            }

            $haystack = Str::lower(Str::ascii(implode(' ', [
                (string) $product->name,
                (string) ($product->sku ?? ''),
                (string) ($product->category ?? ''),
                (string) ($product->unit ?? ''),
            ])));

            $tokens = array_filter(preg_split('/\s+/', Str::lower(Str::ascii($searchQuery))) ?: []);
            foreach ($tokens as $token) {
                if (! str_contains($haystack, $token)) {
                    return false;
                }
            }

            return true;
        })->values();

        $perPage = self::HOME_CATALOG_PER_PAGE;
        $totalFiltered = $filteredProducts->count();
        $totalPages = max(1, (int) ceil($totalFiltered / $perPage));
        $currentPage = max(1, min($totalPages, (int) $request->query('page', 1)));
        $pagedProducts = $filteredProducts->forPage($currentPage, $perPage)->values();

        return view('site.home', [
            'sections' => $sections,
            'products' => $products,
            'pagedProducts' => $pagedProducts,
            'categories' => $categories,
            'catalogPerPage' => $perPage,
            'catalogPage' => $currentPage,
            'catalogTotalPages' => $totalPages,
            'catalogTotalFiltered' => $totalFiltered,
            'catalogQuery' => $searchQuery,
            'catalogCategory' => $selectedCategory,
            'isPreview' => $request->boolean('preview') && auth()->check(),
        ]);
    }

    public function editor(): View
    {
        $publicProducts = $this->publicProducts();
        $contactAgg = ContactSubmission::query()
            ->selectRaw("COUNT(*) as total, COALESCE(SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END), 0) as new_count")
            ->first();

        return view('admin.site.edit', [
            'sections' => SiteSection::resolved(),
            'defaults' => SiteSection::DEFAULTS,
            'publicProducts' => $publicProducts,
            'publicCategories' => collect($this->publicCategories($publicProducts)),
            'featuredProduct' => $publicProducts->first(),
            'contactStats' => [
                'total' => (int) ($contactAgg->total ?? 0),
                'new' => (int) ($contactAgg->new_count ?? 0),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $destinationRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if (! self::isValidDestination(is_string($value) ? $value : null)) {
                $fail('El enlace del botón debe ser una URL válida (https://...) o una sección del sitio (#productos, #contacto).');
            }
        };

        $data = $request->validate(
            [
                'sections' => ['required', 'array'],
                'sections.*.eyebrow' => ['nullable', 'string', 'max:120'],
                'sections.*.title' => ['required', 'string', 'max:160'],
                'sections.*.subtitle' => ['nullable', 'string', 'max:255'],
                'sections.*.content' => ['nullable', 'string', 'max:4000'],
                'sections.*.cta_label' => ['nullable', 'string', 'max:80'],
                'sections.*.cta_url' => ['nullable', 'string', 'max:255', $destinationRule],
                'sections.*.secondary_cta_label' => ['nullable', 'string', 'max:80'],
                'sections.*.secondary_cta_url' => ['nullable', 'string', 'max:255', $destinationRule],
                'sections.*.whatsapp' => [
                    'nullable',
                    'string',
                    'max:32',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        try {
                            InputGuard::normalizePeruPhone(is_string($value) ? $value : null, required: false, field: $attribute);
                        } catch (ValidationException $e) {
                            $fail($e->validator->errors()->first($attribute) ?: 'Ingresa un WhatsApp válido de Perú (+519XXXXXXXX).');
                        }
                    },
                ],
                'sections.*.active' => ['nullable', 'boolean'],
            ],
            [
                'sections.*.eyebrow.max' => 'La etiqueta superior no puede superar los 120 caracteres.',
                'sections.*.title.required' => 'Cada bloque debe conservar un título visible.',
                'sections.*.title.max' => 'El título no puede superar los 160 caracteres.',
                'sections.*.subtitle.max' => 'El subtítulo no puede superar los 255 caracteres.',
                'sections.*.content.max' => 'El contenido no puede superar los 4000 caracteres.',
                'sections.*.cta_label.max' => 'El texto del botón no puede superar los 80 caracteres.',
                'sections.*.secondary_cta_label.max' => 'El texto del botón secundario no puede superar los 80 caracteres.',
            ]
        );

        DB::transaction(function () use ($data): void {
            foreach ($data['sections'] as $key => $section) {
                Validator::make(['section' => $key], ['section' => ['required', 'in:home,banner,about,contact,faq']])->validate();

                $existing = SiteSection::query()->where('section', $key)->first();
                $defaults = SiteSection::DEFAULTS[$key];

                $eyebrow = array_key_exists('eyebrow', $section)
                    ? (trim((string) $section['eyebrow']) !== '' ? trim((string) $section['eyebrow']) : null)
                    : ($existing?->eyebrow ?? ($defaults['eyebrow'] ?? null));
                $subtitle = array_key_exists('subtitle', $section)
                    ? (trim((string) $section['subtitle']) !== '' ? trim((string) $section['subtitle']) : null)
                    : ($existing?->subtitle ?? ($defaults['subtitle'] ?? null));
                $ctaLabel = isset($section['cta_label']) ? trim((string) $section['cta_label']) : '';
                $ctaUrl = isset($section['cta_url']) ? trim((string) $section['cta_url']) : '';
                $secondaryCtaLabel = array_key_exists('secondary_cta_label', $section)
                    ? trim((string) $section['secondary_cta_label'])
                    : (string) ($existing?->secondary_cta_label ?? ($defaults['secondary_cta_label'] ?? ''));
                $secondaryCtaUrl = array_key_exists('secondary_cta_url', $section)
                    ? trim((string) $section['secondary_cta_url'])
                    : (string) ($existing?->secondary_cta_url ?? ($defaults['secondary_cta_url'] ?? ''));
                $rawContent = isset($section['content']) ? trim((string) $section['content']) : '';
                $rawWhatsapp = trim((string) ($section['whatsapp'] ?? ''));
                $whatsappDigits = $key === 'contact'
                    ? InputGuard::normalizePeruPhone($rawWhatsapp, required: false, field: 'sections.contact.whatsapp')
                    : null;

                SiteSection::query()->updateOrCreate(
                    ['section' => $key],
                    [
                        'eyebrow' => $eyebrow,
                        'title' => trim((string) $section['title']),
                        'subtitle' => $subtitle,
                        'content' => $rawContent !== '' ? $rawContent : null,
                        'cta_label' => in_array($key, ['home', 'banner', 'contact'], true) && $ctaLabel !== '' ? $ctaLabel : null,
                        'cta_url' => in_array($key, ['home', 'banner'], true) && $ctaUrl !== '' ? $ctaUrl : null,
                        'secondary_cta_label' => $key === 'home' && $secondaryCtaLabel !== '' ? $secondaryCtaLabel : null,
                        'secondary_cta_url' => $key === 'home' && $secondaryCtaUrl !== '' ? $secondaryCtaUrl : null,
                        'whatsapp' => $whatsappDigits,
                        'active' => (bool) ($section['active'] ?? false),
                        'sort_order' => $defaults['sort_order'],
                    ]
                );
            }
        });

        Cache::forget('site:home_payload_v2');

        return back()->with('success', 'La página pública quedó actualizada.');
    }

    public function contact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $data['name'] = InputGuard::normalizePersonName($data['name'], 'name');
        $data['message'] = InputGuard::cleanText($data['message']);
        $data['phone'] = (string) InputGuard::normalizePeruPhone($data['phone'], required: true, field: 'phone');

        ContactSubmission::query()->create($data);
        $whatsapp = SiteSection::query()->where('section', 'contact')->value('whatsapp');

        if ($whatsapp) {
            $text = "Hola, soy {$data['name']}. {$data['message']}";

            return redirect()->away('https://wa.me/'.preg_replace('/\D+/', '', $whatsapp).'?text='.urlencode($text));
        }

        return redirect()->route('home')->with('contact_sent', 'Recibimos tu consulta. Pronto nos pondremos en contacto contigo.');
    }
}

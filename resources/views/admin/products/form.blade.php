@extends('layouts.admin')
@section('title', $product->exists ? 'Editar producto' : 'Agregar producto')
@section('heading', $product->exists ? 'Editar producto' : 'Nuevo producto')
@section('content')
    <div class="mx-auto max-w-4xl" data-cinema-enter>
        <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-zinc-400 transition hover:text-white">
            <x-icon name="arrow-left" class="size-4" />
            Volver a productos
        </a>

        @php
            $skuMap = $skuMap ?? [];
            $selectedCategoryId = old('category_id', $product->category_id);
            if (! $selectedCategoryId) {
                $matchedCategory = $categories->first(fn ($c) => $c->name === old('category', $product->category))
                    ?? $categories->first();
                $selectedCategoryId = $matchedCategory?->id;
            }
            $initialSkuMeta = $skuMap[(string) $selectedCategoryId] ?? ['prefix' => 'PRD', 'next_sku' => 'PRD-001', 'name' => 'General'];
            $initialSkuValue = old('sku', $product->exists ? ($product->sku ?: $initialSkuMeta['next_sku']) : $initialSkuMeta['next_sku']);
            $originalCategoryId = $product->exists ? (string) ($product->category_id ?: ($categories->first(fn ($c) => $c->name === $product->category)?->id ?? '')) : '';
        @endphp

        <form method="POST" enctype="multipart/form-data" data-price-calc
              data-product-sku-form
              data-sku-map='@json($skuMap)'
              data-next-sku-url="{{ $nextSkuUrl ?? route('admin.products.next_sku') }}"
              data-is-edit="{{ $product->exists ? '1' : '0' }}"
              data-product-id="{{ $product->exists ? $product->id : '' }}"
              data-original-sku="{{ $product->exists ? ($product->sku ?? '') : '' }}"
              data-original-category-id="{{ $originalCategoryId }}"
              action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
              class="panel mt-5 space-y-6 rounded-3xl p-6 sm:p-8">
            @csrf @if($product->exists) @method('PUT') @endif

            <div>
                <p class="text-[11px] font-extrabold uppercase tracking-[.18em] text-fuchsia-300">Catálogo maestro de productos</p>
                <h1 class="mt-1 text-2xl font-extrabold text-white">{{ $product->exists ? 'Editar producto' : 'Nuevo producto' }}</h1>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-xs font-bold text-zinc-300">
                    Nombre del producto
                    <input class="field mt-2" name="name" id="product-name" value="{{ old('name', $product->name) }}" maxlength="160" required placeholder="Ej. Arroz Extra Costeño 5 kg">
                </label>
                <div>
                    <div class="flex items-center justify-between">
                        <label for="product-category" class="text-xs font-bold text-zinc-300">Categoría</label>
                        <a href="{{ route('admin.categories.create') }}" class="text-[11px] font-semibold text-fuchsia-400 hover:text-fuchsia-300 transition">+ Nueva</a>
                    </div>
                    <select class="field mt-2" name="category_id" id="product-category" data-sku-category-select>
                        @foreach($categories as $cat)
                            @php
                                $catPrefix = $skuMap[(string) $cat->id]['prefix'] ?? \App\Models\Product::resolveCategorySkuPrefix($cat->name, $cat->slug);
                            @endphp
                            <option value="{{ $cat->id }}"
                                    data-sku-prefix="{{ $catPrefix }}"
                                    @selected((string) $selectedCategoryId === (string) $cat->id)>
                                {{ $cat->name }} ({{ $catPrefix }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="product-sku" class="inline-flex items-center gap-1.5 text-xs font-bold text-zinc-300">
                            <span>SKU / Código</span>
                            <span data-sku-mode-badge class="font-mono-num rounded-md border border-emerald-400/30 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-bold text-emerald-300">
                                Auto · {{ $initialSkuMeta['prefix'] }}
                            </span>
                        </label>
                        <button type="button" data-sku-regenerate class="text-[11px] font-semibold text-fuchsia-400 hover:text-fuchsia-300 transition">
                            Auto según categoría
                        </button>
                    </div>
                    <input class="field font-mono-num mt-2 uppercase tracking-wide"
                           name="sku"
                           id="product-sku"
                           data-sku-input
                           value="{{ $initialSkuValue }}"
                           maxlength="80"
                           placeholder="Ej. {{ $initialSkuMeta['next_sku'] }}">
                    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-zinc-500">
                        <span data-sku-hint>Estándar automático <strong class="font-mono-num text-zinc-300">{{ $initialSkuMeta['prefix'] }}-NNN</strong> según categoría.</span>
                        @if($product->exists && $product->sku)
                            <button type="button" data-sku-restore-original class="hidden text-[11px] font-semibold text-amber-300 hover:underline">
                                Conservar {{ $product->sku }}
                            </button>
                        @endif
                    </div>
                </div>
                <label class="text-xs font-bold text-zinc-300">
                    Unidad
                    <input class="field mt-2" name="unit" value="{{ old('unit', $product->unit ?: 'unidad') }}" maxlength="40" required placeholder="unidad, kg, litro...">
                </label>
                <label class="text-xs font-bold text-zinc-300">
                    Stock actual
                    <input class="field font-mono-num mt-2" name="stock" type="number" step="0.01" min="0" value="{{ old('stock', $product->stock ?? 0) }}" required>
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-xs font-bold text-zinc-300">
                    Costo de compra unitario (S/)
                    <input class="field font-mono-num mt-2" name="cost" type="number" step="0.01" min="0" value="{{ old('cost', $product->cost ?? 0) }}" required>
                </label>
                <label class="text-xs font-bold text-zinc-300">
                    Otros gastos por unidad (S/)
                    <input class="field font-mono-num mt-2" name="unit_expense" type="number" step="0.01" min="0" value="{{ old('unit_expense', $product->unit_expense ?? 0) }}">
                </label>
                <label class="text-xs font-bold text-zinc-300">
                    Margen objetivo sobre venta (%)
                    <input class="field font-mono-num mt-2" name="margin" type="number" step="0.1" min="0" max="95" value="{{ old('margin', $product->exists && $product->selling_price > 0 ? round((1 - ($product->cost + $product->unit_expense) / $product->selling_price) * 100, 1) : 25) }}" required>
                </label>
                <label class="text-xs font-bold text-zinc-300">
                    Alerta de stock bajo
                    <input class="field font-mono-num mt-2" name="low_stock_at" type="number" step="0.01" min="0" value="{{ old('low_stock_at', $product->low_stock_at ?? 5) }}" required>
                </label>
            </div>

            {{-- Live Pricing Preview Widget --}}
            <div class="rounded-2xl border border-fuchsia-400/20 bg-gradient-to-br from-fuchsia-500/[.08] via-violet-500/[.04] to-transparent p-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-[10px] font-extrabold uppercase tracking-[.18em] text-fuchsia-300">Simulación en tiempo real</p>
                        <p class="mt-1 text-xs text-zinc-400">Precio recomendado = (costo + gastos/u) ÷ (1 − margen)</p>
                    </div>
                    <div class="flex flex-wrap gap-6">
                        <div>
                            <p class="text-[10px] text-zinc-500">Costo total / u</p>
                            <p id="calc-total-cost" class="font-mono-num text-sm font-bold text-zinc-200">S/ 0.00</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-zinc-500">Ganancia / u</p>
                            <p id="calc-unit-profit" class="font-mono-num text-sm font-bold text-emerald-300">S/ 0.00</p>
                        </div>
                        <div>
                            <p class="text-[10px] text-fuchsia-200">Precio sugerido</p>
                            <p id="calc-selling-price" class="font-mono-num text-xl font-extrabold text-white">S/ 0.00</p>
                        </div>
                    </div>
                </div>
                <div class="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-white/[.08]">
                    <div id="calc-margin-bar" class="h-full w-1/4 rounded-full bg-gradient-to-r from-fuchsia-400 to-emerald-400 transition-all duration-300"></div>
                </div>
            </div>

            {{-- Fotografía del producto (guardada en public/images/products/, solo ruta relativa en BD) --}}
            <div class="rounded-2xl border border-white/[.08] bg-white/[.02] p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    <div class="relative size-24 shrink-0 overflow-hidden rounded-2xl border border-white/10 bg-[#F4EFE4]">
                        <img
                            id="product-image-preview"
                            src="{{ $product->image_url }}"
                            alt="{{ $product->name ?: 'Vista previa del producto' }}"
                            class="h-full w-full object-cover"
                        >
                    </div>
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="product-image-input" class="text-xs font-bold text-zinc-200">Imagen del producto (JPG, PNG o WebP · máx. 3 MB)</label>
                            @if($product->image_path)
                                <span class="font-mono-num truncate text-[10px] text-zinc-500">{{ $product->image_path }}</span>
                            @endif
                        </div>
                        <input
                            id="product-image-input"
                            type="file"
                            name="image"
                            accept="image/jpeg,image/png,image/webp"
                            class="field text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-500/20 file:px-3 file:py-1 file:text-xs file:font-bold file:text-emerald-300"
                            onchange="previewProductImage(this)"
                        >
                        @error('image')
                            <p class="text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                        @enderror
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-zinc-500">
                            <span>Se muestra en el efecto flip card del catálogo público y se guarda en <code class="text-zinc-300">public/images/products/</code>.</span>
                            @if($product->exists && $product->image_path)
                                <label class="inline-flex items-center gap-1.5 font-semibold text-rose-300">
                                    <input type="checkbox" name="remove_image" value="1" class="size-3.5 rounded">
                                    <span>Quitar foto actual</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-3 pt-2">
                <label class="flex items-center gap-3 text-xs font-bold text-zinc-300">
                    <input class="size-4 rounded accent-fuchsia-500" type="checkbox" name="active" value="1" @checked(old('active', $product->exists ? $product->active : true))>
                    <span>Producto activo (disponible para operaciones de inventario y registro de ventas)</span>
                </label>

                <label class="flex items-start gap-3 text-xs font-bold text-zinc-400">
                    <input class="mt-0.5 size-4 rounded accent-fuchsia-500" type="checkbox" name="is_public" value="1" @checked(old('is_public', $product->exists ? $product->is_public : false))>
                    <div>
                        <span class="text-zinc-200">Mostrar también en el catálogo de la página web pública</span>
                        <p class="text-[11px] font-normal text-zinc-500">Por defecto está desactivado. Si no lo marcas, este producto <strong>solo existirá en tu panel de administración</strong>.</p>
                    </div>
                </label>
            </div>

            <div class="flex flex-wrap gap-3 pt-2">
                <button class="btn-primary text-xs">{{ $product->exists ? 'Guardar cambios' : 'Guardar producto' }}</button>
                <a href="{{ route('admin.products.index') }}" class="btn-subtle text-xs">Cancelar</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const form = document.querySelector('[data-product-sku-form]');
            if (!form) return;

            const categorySelect = form.querySelector('[data-sku-category-select]');
            const skuInput = form.querySelector('[data-sku-input]');
            const modeBadge = form.querySelector('[data-sku-mode-badge]');
            const hintEl = form.querySelector('[data-sku-hint]');
            const regenerateBtn = form.querySelector('[data-sku-regenerate]');
            const restoreBtn = form.querySelector('[data-sku-restore-original]');
            if (!categorySelect || !skuInput) return;

            let skuMap = {};
            try {
                skuMap = JSON.parse(form.dataset.skuMap || '{}');
            } catch {
                skuMap = {};
            }

            const nextSkuUrl = form.dataset.nextSkuUrl || '';
            const isEdit = form.dataset.isEdit === '1';
            const productId = form.dataset.productId || '';
            const originalSku = (form.dataset.originalSku || '').trim().toUpperCase();
            const originalCategoryId = form.dataset.originalCategoryId || '';

            const initialMeta = skuMap[String(categorySelect.value)] || null;
            const currentVal = skuInput.value.trim().toUpperCase();
            let autoMode = !isEdit
                ? (!currentVal || (initialMeta && currentVal === initialMeta.next_sku))
                : (!originalSku || currentVal === originalSku);

            let activeController = null;

            const setBadge = (mode, prefix) => {
                if (!modeBadge) return;
                if (mode === 'manual') {
                    modeBadge.textContent = 'Personalizado';
                    modeBadge.className = 'font-mono-num rounded-md border border-amber-400/30 bg-amber-500/10 px-1.5 py-0.5 text-[10px] font-bold text-amber-300';
                } else if (mode === 'original') {
                    modeBadge.textContent = 'SKU actual';
                    modeBadge.className = 'font-mono-num rounded-md border border-sky-400/30 bg-sky-500/10 px-1.5 py-0.5 text-[10px] font-bold text-sky-300';
                } else {
                    modeBadge.textContent = `Auto · ${prefix || 'PRD'}`;
                    modeBadge.className = 'font-mono-num rounded-md border border-emerald-400/30 bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-bold text-emerald-300';
                }
            };

            const setHint = (prefix, customMessage = null) => {
                if (!hintEl) return;
                if (customMessage) {
                    hintEl.textContent = customMessage;
                    return;
                }
                hintEl.textContent = `Estándar automático ${prefix || 'PRD'}-NNN según la categoría seleccionada.`;
            };

            const updateRestoreVisibility = () => {
                if (!restoreBtn || !originalSku) return;
                const differs = skuInput.value.trim().toUpperCase() !== originalSku;
                restoreBtn.classList.toggle('hidden', !differs);
            };

            const applyCategorySku = (force = false, fetchFresh = true) => {
                const catId = String(categorySelect.value || '');
                const selectedOpt = categorySelect.selectedOptions?.[0];
                const fallbackPrefix = selectedOpt?.dataset?.skuPrefix || 'PRD';
                const cached = skuMap[catId];
                const prefix = cached?.prefix || fallbackPrefix;

                if (isEdit && originalSku && catId === originalCategoryId && !force) {
                    skuInput.value = originalSku;
                    skuInput.placeholder = `Ej. ${originalSku}`;
                    autoMode = true;
                    setBadge('original', prefix);
                    setHint(prefix, `Conservando el SKU registrado (${originalSku}) de su categoría actual.`);
                    updateRestoreVisibility();
                    return;
                }

                if (!force && !autoMode) {
                    updateRestoreVisibility();
                    return;
                }

                autoMode = true;
                if (cached?.next_sku) {
                    skuInput.value = cached.next_sku;
                    skuInput.placeholder = `Ej. ${cached.next_sku}`;
                }
                setBadge('auto', prefix);
                setHint(prefix);
                updateRestoreVisibility();

                if (fetchFresh && nextSkuUrl && catId) {
                    if (activeController) {
                        activeController.abort();
                    }
                    activeController = typeof AbortController !== 'undefined' ? new AbortController() : null;
                    const url = new URL(nextSkuUrl, window.location.origin);
                    url.searchParams.set('category_id', catId);
                    if (productId) {
                        url.searchParams.set('ignore_id', productId);
                    }

                    fetch(url.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: activeController?.signal,
                    })
                        .then((res) => (res.ok ? res.json() : null))
                        .then((data) => {
                            if (!data || !data.sku || String(categorySelect.value) !== catId) return;
                            skuMap[catId] = {
                                prefix: data.prefix || prefix,
                                next_sku: data.sku,
                                name: data.category_name || cached?.name || '',
                            };
                            if (autoMode) {
                                skuInput.value = data.sku;
                                skuInput.placeholder = `Ej. ${data.sku}`;
                                setBadge('auto', data.prefix || prefix);
                                setHint(data.prefix || prefix);
                                updateRestoreVisibility();
                            }
                        })
                        .catch(() => {
                            // Keep instant precomputed SKU from skuMap
                        });
                }
            };

            categorySelect.addEventListener('change', () => {
                applyCategorySku(false, true);
            });

            skuInput.addEventListener('input', () => {
                const raw = skuInput.value.trim().toUpperCase();
                const catId = String(categorySelect.value || '');
                const cached = skuMap[catId];
                const prefix = cached?.prefix || categorySelect.selectedOptions?.[0]?.dataset?.skuPrefix || 'PRD';

                if (raw === '') {
                    autoMode = true;
                    setBadge('auto', prefix);
                    setHint(prefix, `Si lo dejas vacío, al guardar se asignará automáticamente ${cached?.next_sku || prefix + '-001'}.`);
                } else if (isEdit && originalSku && raw === originalSku && catId === originalCategoryId) {
                    autoMode = true;
                    setBadge('original', prefix);
                    setHint(prefix, `Conservando el SKU registrado (${originalSku}).`);
                } else if (cached && raw === cached.next_sku) {
                    autoMode = true;
                    setBadge('auto', prefix);
                    setHint(prefix);
                } else {
                    autoMode = false;
                    setBadge('manual', prefix);
                    setHint(prefix, 'SKU personalizado. Usa «Auto según categoría» si deseas volver al estándar.');
                }
                updateRestoreVisibility();
            });

            regenerateBtn?.addEventListener('click', () => {
                applyCategorySku(true, true);
            });

            restoreBtn?.addEventListener('click', () => {
                if (!originalSku) return;
                skuInput.value = originalSku;
                autoMode = String(categorySelect.value || '') === originalCategoryId;
                const prefix = skuMap[String(categorySelect.value || '')]?.prefix || 'PRD';
                setBadge(autoMode ? 'original' : 'manual', prefix);
                setHint(prefix, `Se restauró el SKU original (${originalSku}).`);
                updateRestoreVisibility();
            });

            // Estado inicial al abrir la vista
            if (!isEdit) {
                if (autoMode && !skuInput.value.trim()) {
                    applyCategorySku(true, false);
                } else {
                    const pfx = initialMeta?.prefix || 'PRD';
                    setBadge(autoMode ? 'auto' : 'manual', pfx);
                    setHint(pfx);
                }
            } else {
                const pfx = initialMeta?.prefix || 'PRD';
                if (originalSku && currentVal === originalSku) {
                    setBadge('original', pfx);
                    setHint(pfx, `SKU actual: ${originalSku}. Si cambias la categoría, se ajustará automáticamente.`);
                } else if (!originalSku) {
                    applyCategorySku(true, false);
                } else {
                    setBadge('manual', pfx);
                }
                updateRestoreVisibility();
            }
        })();

        function previewProductImage(input) {
            const img = document.getElementById('product-image-preview');
            if (!img || !input.files || !input.files[0]) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                if (typeof e.target?.result === 'string') {
                    img.src = e.target.result;
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    </script>
@endsection

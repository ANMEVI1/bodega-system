@extends('layouts.admin')
@section('title', 'Editar página web')
@section('heading', 'Editor dinámico de página web')
@section('content')
    @php
        $sectionMeta = [
            'home' => [
                'badge' => 'Portada izquierda',
                'label' => 'Portada principal',
                'target' => 'Etiqueta, encabezado (H1), subtítulo y botones principales en /',
                'preview' => 'hero',
                'has_eyebrow' => true,
                'eyebrow_label' => 'Etiqueta superior (sobre el H1)',
                'has_subtitle' => false,
                'has_secondary_cta' => true,
            ],
            'banner' => [
                'badge' => 'Lámina derecha',
                'label' => 'Vitrina y lámina fotográfica',
                'target' => 'Pie editorial bajo la escena 3D (o portada de respaldo si ocultas Portada)',
                'preview' => 'hero',
                'has_eyebrow' => true,
                'eyebrow_label' => 'Texto de indicación en la escena 3D',
                'has_subtitle' => false,
                'has_secondary_cta' => false,
            ],
            'about' => [
                'badge' => 'Sección #nosotros',
                'label' => 'Sobre nosotros',
                'target' => 'Relato, subtítulo e identidad de la bodega en la web pública',
                'preview' => 'about',
                'has_eyebrow' => true,
                'eyebrow_label' => 'Etiqueta de sección (01 · Sobre nosotros)',
                'has_subtitle' => true,
                'subtitle_label' => 'Nota breve de apoyo (opcional)',
                'has_secondary_cta' => false,
            ],
            'faq' => [
                'badge' => 'Sección #preguntas',
                'label' => 'Preguntas frecuentes',
                'target' => 'Acordeón desplegable automático en formato ¿Pregunta? Respuesta',
                'preview' => 'faq',
                'has_eyebrow' => true,
                'eyebrow_label' => 'Etiqueta de sección (03 · Orientación)',
                'has_subtitle' => true,
                'subtitle_label' => 'Subtítulo explicativo junto al acordeón',
                'has_secondary_cta' => false,
            ],
            'contact' => [
                'badge' => 'Sección #contacto + Barra',
                'label' => 'Contacto y WhatsApp',
                'target' => 'Bloque final, horario/dirección, botón de formulario y canal WhatsApp',
                'preview' => 'contact',
                'has_eyebrow' => true,
                'eyebrow_label' => 'Etiqueta de sección (04 · Contacto directo)',
                'has_subtitle' => true,
                'subtitle_label' => 'Dirección y horario visible en el bloque',
                'has_secondary_cta' => false,
            ],
        ];
        $activeCount = $sections->filter(fn ($s) => (bool) old("sections.{$s->section}.active", $s->active))->count();
        $initialWhatsapp = old('sections.contact.whatsapp', $sections['contact']->whatsapp);
        $initialWhatsappDigits = $initialWhatsapp ? preg_replace('/\D+/', '', (string) $initialWhatsapp) : '';
    @endphp

    <div data-cinema-enter class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-fuchsia-300/90">Presencia digital sincronizada</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">Tu vitrina pública en vivo</h1>
            <p class="mt-1 text-xs text-zinc-400">Edita cada bloque de la web principal y observa exactamente cómo luce en el sitio real antes de guardar.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.contacts.index') }}" class="btn-subtle text-xs">
                <x-icon name="message" class="size-4 text-fuchsia-300" />
                <span>Consultas web ({{ $contactStats['total'] }})</span>
                @if($contactStats['new'] > 0)
                    <span class="rounded-full bg-emerald-500/20 px-2 py-0.5 text-[10px] font-extrabold text-emerald-200">{{ $contactStats['new'] }} nuevas</span>
                @endif
            </a>
            <a href="{{ route('admin.products.index') }}" class="btn-subtle text-xs">
                <x-icon name="shopping-bag" class="size-4 text-emerald-300" />
                <span>Productos públicos ({{ $publicProducts->count() }})</span>
            </a>
            <a target="_blank" rel="noopener noreferrer" href="{{ route('home') }}" class="btn-subtle text-xs">
                <x-icon name="store" class="size-4 text-amber-300" />
                <span>Abrir sitio público</span>
                <x-icon name="arrow-up-right" class="size-3.5" />
            </a>
        </div>
    </div>

    {{-- KPIs de sincronización real con el Home --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="panel spotlight-card rounded-3xl p-5">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[.14em] text-zinc-400">Bloques visibles</p>
                <span class="grid size-8 place-items-center rounded-xl bg-fuchsia-500/15 text-fuchsia-300">
                    <x-icon name="globe" class="size-4" />
                </span>
            </div>
            <p class="font-mono-num mt-3 text-2xl font-black text-white">
                <span data-preview-active-count>{{ $activeCount }}</span> / {{ $sections->count() }}
            </p>
            <p class="mt-1 text-[11px] text-zinc-400">Secciones activas en la portada</p>
        </div>

        <div class="panel spotlight-card rounded-3xl p-5">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[.14em] text-zinc-400">Catálogo automático</p>
                <span class="grid size-8 place-items-center rounded-xl bg-emerald-500/15 text-emerald-300">
                    <x-icon name="package" class="size-4" />
                </span>
            </div>
            <p class="font-mono-num mt-3 text-2xl font-black text-white">{{ $publicProducts->count() }}</p>
            <p class="mt-1 text-[11px] text-zinc-400">
                {{ $publicCategories->count() }} {{ $publicCategories->count() === 1 ? 'categoría visible' : 'categorías visibles' }} desde Productos
            </p>
        </div>

        <div class="panel spotlight-card rounded-3xl p-5">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[.14em] text-zinc-400">Destacado del día</p>
                <span class="grid size-8 place-items-center rounded-xl bg-amber-500/15 text-amber-300">
                    <x-icon name="sparkles" class="size-4" />
                </span>
            </div>
            @if($featuredProduct)
                <p class="mt-3 truncate text-base font-extrabold text-white">{{ $featuredProduct->name }}</p>
                <p class="font-mono-num mt-1 text-xs font-bold text-amber-300">S/ {{ number_format((float) $featuredProduct->selling_price, 2) }} · Automático en portada</p>
            @else
                <p class="mt-3 text-base font-bold text-zinc-300">Sin artículos públicos</p>
                <p class="mt-1 text-[11px] text-zinc-400">Marca un producto como público con stock</p>
            @endif
        </div>

        <div class="panel spotlight-card rounded-3xl p-5">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-[.14em] text-zinc-400">Canal WhatsApp</p>
                <span class="grid size-8 place-items-center rounded-xl bg-emerald-500/15 text-emerald-300">
                    <x-icon name="whatsapp" class="size-4" />
                </span>
            </div>
            <p data-preview-wa-badge class="font-mono-num mt-3 truncate text-base font-extrabold {{ strlen($initialWhatsappDigits) >= 8 ? 'text-emerald-300' : 'text-amber-300' }}">
                {{ strlen($initialWhatsappDigits) >= 8 ? '+'.$initialWhatsappDigits : 'Sin configurar' }}
            </p>
            <p class="mt-1 text-[11px] text-zinc-400">Barra superior y redirección del formulario</p>
        </div>
    </div>

    <div data-site-editor data-defaults="{{ json_encode($defaults) }}" class="mt-6 grid items-start gap-6 xl:grid-cols-[1.04fr_.96fr]">
        {{-- COLUMNA IZQUIERDA: FORMULARIO ESTRUCTURADO POR SECCIONES --}}
        <form id="site-editor-form" method="POST" action="{{ route('admin.site.update') }}" class="space-y-4">
            @csrf @method('PUT')

            {{-- Barra de filtro rápido de secciones + estado de cambios --}}
            <div class="panel flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-3">
                <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filtrar bloque editorial">
                    <button type="button" data-section-tab="all" aria-selected="true"
                        class="rounded-full border border-emerald-400/40 bg-emerald-500/20 px-3 py-1.5 text-[11px] font-bold text-emerald-200 transition">
                        Todos (5)
                    </button>
                    @foreach($sections as $key => $section)
                        @php $meta = $sectionMeta[$key] ?? ['label' => $key]; @endphp
                        <button type="button" data-section-tab="{{ $key }}" aria-selected="false"
                            class="rounded-full border border-white/10 bg-white/3 px-3 py-1.5 text-[11px] font-semibold text-zinc-400 transition hover:border-white/25 hover:text-zinc-200">
                            {{ $meta['label'] }}
                        </button>
                    @endforeach
                </div>

                <span data-editor-dirty-badge class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/3 px-3 py-1 text-[11px] font-semibold text-zinc-400">
                    <span class="size-1.5 rounded-full bg-emerald-400" data-dirty-dot></span>
                    <span data-dirty-text>Sincronizado</span>
                </span>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-400/20 bg-emerald-500/8 px-4 py-2.5 text-[11px] text-emerald-200">
                <div class="flex items-center gap-2">
                    <x-icon name="sparkles" class="size-4 shrink-0 text-emerald-300" />
                    <span><strong>Sincronización integral:</strong> la vista previa de la derecha carga tu página web real (<code class="text-emerald-100">/</code>) y el chatbot de tienda lee estos mismos textos y tu catálogo público.</span>
                </div>
            </div>

            @foreach($sections as $key => $section)
                @php
                    $meta = $sectionMeta[$key] ?? ['badge' => $key, 'label' => $key, 'target' => '', 'preview' => 'hero', 'has_eyebrow' => false, 'has_subtitle' => false, 'has_secondary_cta' => false];
                    $defaultRow = $defaults[$key] ?? [];
                    $isActive = (bool) old("sections.$key.active", $section->active);
                    $eyebrowValue = old("sections.$key.eyebrow", $section->eyebrow ?? ($defaultRow['eyebrow'] ?? ''));
                    $titleValue = old("sections.$key.title", $section->title);
                    $subtitleValue = old("sections.$key.subtitle", $section->subtitle ?? ($defaultRow['subtitle'] ?? ''));
                    $contentValue = old("sections.$key.content", $section->content);
                    $ctaLabelValue = old("sections.$key.cta_label", $section->cta_label);
                    $ctaUrlValue = old("sections.$key.cta_url", $section->cta_url);
                    $secondaryCtaLabelValue = old("sections.$key.secondary_cta_label", $section->secondary_cta_label ?? ($defaultRow['secondary_cta_label'] ?? ''));
                    $secondaryCtaUrlValue = old("sections.$key.secondary_cta_url", $section->secondary_cta_url ?? ($defaultRow['secondary_cta_url'] ?? ''));
                @endphp

                <section data-section-card="{{ $key }}" data-preview-jump="{{ $meta['preview'] }}"
                    class="panel spotlight-card rounded-3xl p-5 transition sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-white/[.07] pb-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full border border-emerald-400/25 bg-emerald-500/12 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-[.16em] text-emerald-300">
                                    {{ $meta['badge'] }}
                                </span>
                                <span class="text-[11px] font-medium text-zinc-400">{{ $meta['target'] }}</span>
                            </div>
                            <h2 class="mt-2 text-lg font-extrabold text-white">{{ $meta['label'] }}</h2>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" data-reset-section="{{ $key }}"
                                class="rounded-full border border-white/10 bg-white/3 px-3 py-1.5 text-[11px] font-semibold text-zinc-400 transition hover:border-white/25 hover:text-zinc-100"
                                title="Restaurar texto sugerido para este bloque">
                                Restaurar
                            </button>

                            <label class="inline-flex cursor-pointer items-center gap-2.5 rounded-full border border-white/12 bg-white/4 px-3 py-1.5 text-xs font-semibold text-zinc-200 transition hover:border-white/25">
                                <input type="hidden" name="sections[{{ $key }}][active]" value="0">
                                <input
                                    type="checkbox"
                                    name="sections[{{ $key }}][active]"
                                    value="1"
                                    data-section-input="{{ $key }}"
                                    data-field-role="active"
                                    class="peer sr-only"
                                    @checked($isActive)
                                >
                                <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full bg-zinc-700 transition peer-checked:bg-emerald-500 after:absolute after:left-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-4"></span>
                                <span data-visibility-label="{{ $key }}" class="{{ $isActive ? 'text-emerald-300' : 'text-zinc-400' }}">
                                    {{ $isActive ? 'Visible en el sitio' : 'Oculto' }}
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4">
                        @if($meta['has_eyebrow'] ?? false)
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="section-{{ $key }}-eyebrow" class="text-xs font-bold text-zinc-300">{{ $meta['eyebrow_label'] ?? 'Etiqueta superior' }}</label>
                                    <span class="font-mono-num text-[10px] text-zinc-500" data-char-count="section-{{ $key }}-eyebrow">{{ mb_strlen((string) $eyebrowValue) }}/120</span>
                                </div>
                                <input
                                    id="section-{{ $key }}-eyebrow"
                                    class="field mt-1.5 text-xs"
                                    name="sections[{{ $key }}][eyebrow]"
                                    value="{{ $eyebrowValue }}"
                                    maxlength="120"
                                    data-section-input="{{ $key }}"
                                    data-field-role="eyebrow"
                                    data-char-target="section-{{ $key }}-eyebrow"
                                >
                                @error("sections.$key.eyebrow")
                                    <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <label for="section-{{ $key }}-title" class="text-xs font-bold text-zinc-300">Título del bloque</label>
                                <span class="font-mono-num text-[10px] text-zinc-500" data-char-count="section-{{ $key }}-title">{{ mb_strlen((string) $titleValue) }}/160</span>
                            </div>
                            <input
                                id="section-{{ $key }}-title"
                                class="field mt-1.5 @error("sections.$key.title") border-rose-400/60 @enderror"
                                name="sections[{{ $key }}][title]"
                                value="{{ $titleValue }}"
                                maxlength="160"
                                data-section-input="{{ $key }}"
                                data-field-role="title"
                                data-char-target="section-{{ $key }}-title"
                                required
                            >
                            @error("sections.$key.title")
                                <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>

                        @if($meta['has_subtitle'] ?? false)
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="section-{{ $key }}-subtitle" class="text-xs font-bold text-zinc-300">{{ $meta['subtitle_label'] ?? 'Subtítulo' }}</label>
                                    <span class="font-mono-num text-[10px] text-zinc-500" data-char-count="section-{{ $key }}-subtitle">{{ mb_strlen((string) $subtitleValue) }}/255</span>
                                </div>
                                <input
                                    id="section-{{ $key }}-subtitle"
                                    class="field mt-1.5 text-xs"
                                    name="sections[{{ $key }}][subtitle]"
                                    value="{{ $subtitleValue }}"
                                    maxlength="255"
                                    data-section-input="{{ $key }}"
                                    data-field-role="subtitle"
                                    data-char-target="section-{{ $key }}-subtitle"
                                >
                                @error("sections.$key.subtitle")
                                    <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        @if($key === 'faq')
                            {{-- Constructor visual estructurado para Preguntas Frecuentes --}}
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="text-xs font-bold text-zinc-300">Preguntas y respuestas interactivas</span>
                                        <p class="text-[11px] text-zinc-400">Cada fila crea un desplegable ordenado en la sección Preguntas frecuentes del sitio.</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" data-faq-toggle-raw class="rounded-full border border-white/10 bg-white/3 px-3 py-1 text-[11px] font-semibold text-zinc-400 transition hover:border-white/25 hover:text-zinc-100">
                                            Modo texto
                                        </button>
                                        <button type="button" data-faq-add class="inline-flex items-center gap-1 rounded-full border border-emerald-400/35 bg-emerald-500/15 px-3 py-1 text-[11px] font-bold text-emerald-300 transition hover:bg-emerald-500/25">
                                            <x-icon name="plus" class="size-3.5" />
                                            <span>Agregar pregunta</span>
                                        </button>
                                    </div>
                                </div>

                                <div data-faq-builder class="mt-3 space-y-2.5"></div>

                                <div data-faq-raw-wrap class="mt-3 hidden">
                                    <textarea
                                        id="section-faq-content"
                                        class="field min-h-32 font-mono text-xs leading-6"
                                        name="sections[faq][content]"
                                        maxlength="4000"
                                        data-section-input="faq"
                                        data-field-role="content"
                                        placeholder="¿Cuál es su horario? Atendemos todos los días de 7:00 a.m. a 10:00 p.m."
                                    >{{ $contentValue }}</textarea>
                                    <p class="mt-1.5 text-[11px] text-zinc-500">Formato: una pregunta por línea terminada en signo de cierre <code class="text-zinc-300">?</code> seguida de su respuesta.</p>
                                </div>
                                @error("sections.$key.content")
                                    <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="section-{{ $key }}-content" class="text-xs font-bold text-zinc-300">Texto descriptivo</label>
                                    <span class="font-mono-num text-[10px] text-zinc-500" data-char-count="section-{{ $key }}-content">{{ mb_strlen((string) $contentValue) }}/4000</span>
                                </div>
                                <textarea
                                    id="section-{{ $key }}-content"
                                    class="field mt-1.5 min-h-24"
                                    name="sections[{{ $key }}][content]"
                                    maxlength="4000"
                                    data-section-input="{{ $key }}"
                                    data-field-role="content"
                                    data-char-target="section-{{ $key }}-content"
                                >{{ $contentValue }}</textarea>
                                @error("sections.$key.content")
                                    <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        @if(in_array($key, ['home', 'banner', 'contact'], true))
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="section-{{ $key }}-cta-label" class="text-xs font-bold text-zinc-300">
                                        {{ $key === 'contact' ? 'Texto del botón de envío' : ($key === 'banner' ? 'Enlace opcional en la lámina' : 'Texto del botón principal') }}
                                    </label>
                                    <input
                                        id="section-{{ $key }}-cta-label"
                                        class="field mt-1.5"
                                        name="sections[{{ $key }}][cta_label]"
                                        value="{{ $ctaLabelValue }}"
                                        maxlength="80"
                                        data-section-input="{{ $key }}"
                                        data-field-role="cta_label"
                                        placeholder="{{ $key === 'contact' ? 'Enviar consulta' : 'Explorar catálogo' }}"
                                    >
                                    @error("sections.$key.cta_label")
                                        <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                    @enderror
                                </div>

                                @if(in_array($key, ['home', 'banner'], true))
                                    <div>
                                        <label for="section-{{ $key }}-cta-url" class="text-xs font-bold text-zinc-300">Destino al hacer clic</label>
                                        <input
                                            id="section-{{ $key }}-cta-url"
                                            class="field font-mono-num mt-1.5 text-xs @error("sections.$key.cta_url") border-rose-400/60 @enderror"
                                            type="text"
                                            name="sections[{{ $key }}][cta_url]"
                                            value="{{ $ctaUrlValue }}"
                                            maxlength="255"
                                            data-section-input="{{ $key }}"
                                            data-field-role="cta_url"
                                            data-url-validate
                                            placeholder="#productos o https://…"
                                        >
                                        <p data-url-hint class="mt-1 hidden text-[11px] font-semibold text-amber-300">Usa #sección (#productos, #contacto), /ruta o https://…</p>
                                        @error("sections.$key.cta_url")
                                            <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                        @enderror
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @foreach([
                                                ['#productos', 'Catálogo'],
                                                ['#contacto', 'Contacto'],
                                                ['#nosotros', 'Nosotros'],
                                                ['#preguntas', 'Preguntas'],
                                            ] as [$presetUrl, $presetLabel])
                                                <button type="button" data-cta-preset="{{ $presetUrl }}" data-cta-target="section-{{ $key }}-cta-url"
                                                    class="rounded-full border border-white/10 bg-white/3 px-2.5 py-0.5 text-[10px] font-semibold text-zinc-400 transition hover:border-emerald-400/40 hover:text-emerald-300">
                                                    {{ $presetLabel }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($meta['has_secondary_cta'] ?? false)
                            <div class="grid gap-4 border-t border-white/[.06] pt-4 sm:grid-cols-2">
                                <div>
                                    <label for="section-{{ $key }}-secondary-cta-label" class="text-xs font-bold text-zinc-300">Botón secundario de portada (opcional)</label>
                                    <input
                                        id="section-{{ $key }}-secondary-cta-label"
                                        class="field mt-1.5 text-xs"
                                        name="sections[{{ $key }}][secondary_cta_label]"
                                        value="{{ $secondaryCtaLabelValue }}"
                                        maxlength="80"
                                        data-section-input="{{ $key }}"
                                        data-field-role="secondary_cta_label"
                                        placeholder="Hacer una consulta"
                                    >
                                    @error("sections.$key.secondary_cta_label")
                                        <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="section-{{ $key }}-secondary-cta-url" class="text-xs font-bold text-zinc-300">Destino botón secundario</label>
                                    <input
                                        id="section-{{ $key }}-secondary-cta-url"
                                        class="field font-mono-num mt-1.5 text-xs @error("sections.$key.secondary_cta_url") border-rose-400/60 @enderror"
                                        type="text"
                                        name="sections[{{ $key }}][secondary_cta_url]"
                                        value="{{ $secondaryCtaUrlValue }}"
                                        maxlength="255"
                                        data-section-input="{{ $key }}"
                                        data-field-role="secondary_cta_url"
                                        data-url-validate
                                        placeholder="#contacto"
                                    >
                                    <p data-url-hint class="mt-1 hidden text-[11px] font-semibold text-amber-300">Usa #sección (#productos, #contacto), /ruta o https://…</p>
                                    @error("sections.$key.secondary_cta_url")
                                        <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        @if($key === 'contact')
                            <div class="rounded-2xl border border-emerald-400/15 bg-emerald-500/4 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label for="section-contact-whatsapp" class="inline-flex items-center gap-2 text-xs font-bold text-emerald-200">
                                        <x-icon name="whatsapp" class="size-4 text-emerald-400" />
                                        <span>WhatsApp del negocio (código de país + número)</span>
                                    </label>
                                    <a
                                        href="{{ strlen($initialWhatsappDigits) >= 8 ? 'https://wa.me/'.$initialWhatsappDigits : '#' }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        data-wa-test-link
                                        class="inline-flex items-center gap-1 rounded-full border border-emerald-400/25 bg-emerald-500/10 px-2.5 py-1 text-[10px] font-bold text-emerald-200 transition hover:bg-emerald-500/20 {{ strlen($initialWhatsappDigits) >= 8 ? '' : 'pointer-events-none opacity-40' }}"
                                    >
                                        <span>Probar enlace wa.me</span>
                                        <x-icon name="arrow-up-right" class="size-3" />
                                    </a>
                                </div>

                                <input
                                    id="section-contact-whatsapp"
                                    class="field font-mono-num mt-2 @error('sections.contact.whatsapp') border-rose-400/60 @enderror"
                                    name="sections[contact][whatsapp]"
                                    type="tel"
                                    value="{{ old('sections.contact.whatsapp') !== null ? (string) old('sections.contact.whatsapp') : (strlen($initialWhatsappDigits) > 2 ? '+'.$initialWhatsappDigits : '+51') }}"
                                    maxlength="12"
                                    pattern="(\+51|\+519[0-9]{8})?"
                                    inputmode="numeric"
                                    data-section-input="contact"
                                    data-field-role="whatsapp"
                                    data-peru-phone="optional"
                                    title="Solo números de Perú: +51 seguido de 9 dígitos"
                                    placeholder="+51987654321"
                                >
                                @error('sections.contact.whatsapp')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-300">{{ $message }}</p>
                                @enderror
                                <p data-wa-helper class="mt-2 text-[11px] leading-5 text-zinc-400">
                                    Conecta directamente el botón <strong class="text-zinc-200">WhatsApp</strong> de la barra superior, el bloque de contacto y la redirección automática tras enviar una consulta. Si lo dejas vacío, el formulario solo registra la consulta en el panel.
                                </p>
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach

            <div class="panel sticky bottom-20 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-3 shadow-xl lg:bottom-5">
                <p class="text-xs text-zinc-400">
                    Los cambios se aplican al instante en <span class="font-mono-num font-bold text-white">/</span> al guardar.
                </p>
                <button type="submit" class="btn-primary text-xs">
                    <x-icon name="check-circle" class="size-4" />
                    <span>Guardar cambios del sitio</span>
                </button>
            </div>
        </form>

        {{-- COLUMNA DERECHA: VISTA PREVIA REAL DE / EN TIEMPO REAL (IFRAME SINCRONIZADO) --}}
        <aside class="panel overflow-hidden rounded-3xl xl:sticky xl:top-20" aria-label="Vista previa en tiempo real">
            <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-white/8 px-4 py-3">
                <div class="flex items-center gap-2">
                    <span class="status-ping size-2 rounded-full bg-emerald-400"></span>
                    <span class="text-xs font-extrabold text-white">Sitio real en vivo</span>
                    <span class="hidden font-mono-num text-[10px] text-zinc-500 sm:inline">/</span>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" data-preview-reload title="Recargar versión actual desde base de datos"
                        class="rounded-full border border-white/10 bg-white/4 px-2.5 py-1 text-[10px] font-bold text-zinc-300 transition hover:border-white/25 hover:text-white">
                        Recargar real
                    </button>
                    <div class="flex items-center gap-1 rounded-full border border-white/10 bg-white/3 p-0.5">
                        <button type="button" data-preview-mode="desktop" aria-pressed="true"
                            class="rounded-full bg-emerald-500/20 px-2.5 py-1 text-[10px] font-bold text-emerald-200 transition">
                            Escritorio
                        </button>
                        <button type="button" data-preview-mode="mobile" aria-pressed="false"
                            class="rounded-full px-2.5 py-1 text-[10px] font-bold text-zinc-400 transition hover:text-zinc-200">
                            Móvil
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-1.5 border-b border-white/6 px-4 py-2 text-[10px]">
                @foreach([
                    ['hero', 'Portada y lámina'],
                    ['about', 'Nosotros'],
                    ['catalog', 'Catálogo'],
                    ['faq', 'Preguntas'],
                    ['contact', 'Contacto'],
                ] as [$anchor, $label])
                    <button type="button" data-preview-scroll="{{ $anchor }}"
                        class="rounded-md border border-white/8 bg-white/2 px-2 py-1 font-semibold text-zinc-400 transition hover:border-white/20 hover:text-white">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div data-preview-stage class="relative h-[calc(100vh-13.5rem)] min-h-[540px] w-full overflow-hidden bg-[#192315]/10 p-2 sm:p-3">
                <div data-preview-frame-shell class="relative mx-auto h-full w-full overflow-hidden rounded-xl border border-white/15 bg-[#F4EFE4] shadow-2xl transition-all duration-300">
                    <iframe
                        data-site-preview-frame
                        src="{{ route('home', ['preview' => 1]) }}"
                        title="Vista previa real de Bodega Los Olivos"
                        class="block border-0 bg-[#F4EFE4]"
                        loading="eager"
                    ></iframe>
                </div>
            </div>
        </aside>
    </div>
@endsection

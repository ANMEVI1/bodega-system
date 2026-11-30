@extends('layouts.site')
@section('content')
    @php
        $inPreview = (bool) ($isPreview ?? false);
        $bannerSection = $sections['banner'];
        $hero = $sections['home']->active ? $sections['home'] : $bannerSection;
        $heroUrl = trim((string) ($hero->cta_url ?? '')) ?: '#productos';
        $heroExternal = preg_match('/^https?:\/\//i', $heroUrl) === 1;
        $heroSecondaryLabel = $sections['home']->active ? trim((string) ($sections['home']->secondary_cta_label ?? '')) : '';
        $heroSecondaryUrl = trim((string) ($sections['home']->secondary_cta_url ?? '')) ?: '#contacto';
        $heroSecondaryExternal = preg_match('/^https?:\/\//i', $heroSecondaryUrl) === 1;
        $bannerUrl = trim((string) ($bannerSection->cta_url ?? '')) ?: '#productos';
        $bannerExternal = preg_match('/^https?:\/\//i', $bannerUrl) === 1;
        $featuredProduct = $products->first();
        $whatsappDigits = $sections['contact']->whatsapp ? preg_replace('/\D+/', '', $sections['contact']->whatsapp) : null;
    @endphp
    <main class="relative z-10">
        {{-- 1. PORTADA EDITORIAL ASIMÉTRICA + LÁMINA INTERACTIVA DE LA BODEGA --}}
        @if($inPreview || $sections['home']->active || $bannerSection->active)
        <section data-hero-scene data-preview-anchor="hero" class="border-b border-[#192315]/14 bg-[#F4EFE4]/78 {{ ! ($sections['home']->active || $bannerSection->active) ? 'hidden' : '' }}">
            <div data-live-hero-grid class="mx-auto grid max-w-7xl items-start gap-10 px-5 pb-14 pt-10 sm:px-8 sm:pb-20 sm:pt-14 {{ $bannerSection->active ? 'lg:grid-cols-[1.08fr_.92fr] lg:gap-14' : 'max-w-4xl' }} lg:py-20">
                {{-- Columna izquierda: Jerarquía tipográfica editorial --}}
                <div class="flex flex-col justify-between pt-1">
                    <div>
                        <p data-cinema-enter data-live-hero-eyebrow style="--enter-delay: 0" class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#A44A28]">
                            {{ $hero->eyebrow ?: 'Bodega Los Olivos · Atención diaria en tu barrio' }}
                        </p>

                        <h1 data-cinema-enter data-live-hero-title style="--enter-delay: 1"
                            class="font-editorial mt-5 max-w-2xl text-[2.85rem] font-medium leading-[0.98] tracking-tight text-[#192315] sm:text-[4rem] lg:text-[4.65rem]">
                            {{ $hero->title }}
                        </h1>

                        @if($inPreview || $hero->content)
                            <p data-cinema-enter data-live-hero-content style="--enter-delay: 2"
                               class="mt-6 max-w-xl whitespace-pre-line text-base leading-[1.7] text-[#4C493E] sm:text-lg {{ $hero->content ? '' : 'hidden' }}">
                                {{ $hero->content }}
                            </p>
                        @endif

                        <div data-cinema-enter style="--enter-delay: 3" class="mt-8 flex flex-wrap items-center gap-3.5">
                            <a href="{{ $heroUrl }}" data-live-hero-cta @if($heroExternal) target="_blank" rel="noopener noreferrer" @endif class="editorial-btn-primary">
                                <span data-live-hero-cta-label>{{ $hero->cta_label ?: 'Explorar catálogo' }}</span>
                                <x-icon name="{{ $heroExternal ? 'arrow-up-right' : 'arrow-right' }}" class="size-4" />
                            </a>
                            @if($inPreview || $heroSecondaryLabel !== '')
                                <a href="{{ $heroSecondaryUrl }}" data-live-hero-secondary @if($heroSecondaryExternal) target="_blank" rel="noopener noreferrer" @endif class="editorial-btn-secondary {{ $heroSecondaryLabel !== '' ? '' : 'hidden' }}">
                                    <x-icon name="message" class="size-4 text-[#A44A28]" />
                                    <span data-live-hero-secondary-label>{{ $heroSecondaryLabel ?: 'Hacer una consulta' }}</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Cifras reales del catálogo actual, sin tarjetas ni rellenos --}}
                    <dl data-cinema-enter style="--enter-delay: 4"
                        class="mt-12 grid grid-cols-2 divide-x divide-[#192315]/14 border-y border-[#192315]/14 py-4 sm:grid-cols-3">
                        <div class="pr-4">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#595548]">En vitrina hoy</dt>
                            <dd class="font-mono-num mt-1.5 text-lg font-semibold text-[#192315]">
                                {{ $products->count() }} {{ $products->count() === 1 ? 'producto' : 'productos' }}
                            </dd>
                        </div>

                        <div class="px-4">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#595548]">Categorías</dt>
                            <dd class="font-mono-num mt-1.5 text-lg font-semibold text-[#192315]">
                                {{ $categories->count() > 0 ? $categories->count() : 'Despensa' }}
                            </dd>
                        </div>

                        <div class="col-span-2 mt-4 border-t border-[#192315]/10 pt-3 sm:col-span-1 sm:mt-0 sm:border-t-0 sm:pl-4 sm:pt-0">
                            <dt class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#A44A28]">
                                {{ $featuredProduct ? 'Destacado del día' : 'Horario y reserva' }}
                            </dt>
                            <dd class="mt-1.5 flex items-baseline justify-between gap-2 text-sm font-semibold text-[#192315]">
                                @if($featuredProduct)
                                    <span class="truncate">{{ $featuredProduct->name }}</span>
                                    <span class="font-mono-num shrink-0 text-[#263822]">S/ {{ number_format((float) $featuredProduct->selling_price, 2) }}</span>
                                @else
                                    <span>Pedidos por WhatsApp</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                @if($inPreview || $bannerSection->active)
                @php
                    $catalogPreviewPayload = $inPreview ? [] : $products->map(function ($p) {
                        $low = (float) $p->stock <= (float) $p->low_stock_at;
                        return [
                            'name' => $p->name,
                            'category' => $p->category ?: 'Despensa',
                            'unit' => $p->unit ?: 'unidad',
                            'price_formatted' => 'S/ '.number_format((float) $p->selling_price, 2),
                            'status_label' => $low ? 'Últimas unidades' : 'En stock',
                            'low_stock' => $low,
                        ];
                    })->values()->all();
                @endphp
                {{-- Columna derecha: Escena 3D interactiva (bodega-3d.glb + Three.js + respaldo fotográfico; en ?preview=1 se muestra la lámina fotográfica instantánea sin montar WebGL pesado) --}}
                <figure data-bodega-stage data-live-banner-figure class="relative border border-[#192315]/18 bg-[#FAF7EF] {{ $bannerSection->active ? '' : 'hidden' }}">
                    <div
                        data-bodega-viewport
                        @if(! $inPreview)
                            data-model-url="{{ asset('models/bodega-3d.glb') }}"
                            data-bodega-catalog="{{ json_encode($catalogPreviewPayload) }}"
                        @endif
                        class="bodega-viewport relative aspect-5/4 w-full overflow-hidden bg-[#192315] sm:aspect-16/12"
                    >
                        <img
                            src="{{ asset('images/bodega-peru.jpg') }}"
                            alt="Interior de bodega peruana moderna con abarrotes, granos andinos, frutas frescas y pan del día"
                            width="1376"
                            height="768"
                            fetchpriority="high"
                            decoding="async"
                            draggable="false"
                            data-bodega-img
                            class="bodega-stage-media is-idle h-full w-full select-none object-cover transition-opacity duration-500"
                        >
                        @if(! $inPreview)
                        <canvas
                            data-bodega-canvas
                            class="bodega-canvas-3d absolute inset-0 h-full w-full touch-none opacity-0 transition-opacity duration-500"
                            aria-label="Recorrido interactivo 3D por la bodega"
                        ></canvas>

                        {{-- Estado de carga 3D (Spinner circular + progreso real .glb) & expand --}}
                        <div class="pointer-events-none absolute inset-x-3 top-3 z-20 flex items-start justify-between gap-2">
                            <div data-bodega-loading class="inline-flex min-w-42 flex-col gap-1.5 rounded-xs border border-[#FAF7EF]/25 bg-[#192315]/92 px-3 py-2 text-[10px] font-semibold text-[#F4EFE4] shadow-md transition-opacity duration-200">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="editorial-spinner-ring size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9.5" stroke="rgba(250,247,239,0.22)" stroke-width="2.4" />
                                            <path d="M12 2.5a9.5 9.5 0 0 1 9.5 9.5" stroke="#D8B49A" stroke-width="2.4" stroke-linecap="round" />
                                        </svg>
                                        <span>Vista 3D</span>
                                    </span>
                                    <span data-bodega-progress-text class="font-mono-num text-[#D8B49A]">0%</span>
                                </div>
                                <div class="h-0.5 w-full overflow-hidden rounded-full bg-[#FAF7EF]/15">
                                    <div data-bodega-progress-bar class="h-full w-[8%] bg-[#D8B49A] transition-[width] duration-150 ease-out"></div>
                                </div>
                            </div>
                            <span data-bodega-hover-tip class="hidden rounded-xs border border-[#192315]/25 bg-[#FAF7EF] px-2.5 py-1 text-[11px] font-semibold text-[#192315] shadow-md"></span>
                            <button
                                type="button"
                                data-bodega-expand
                                aria-pressed="false"
                                title="Ampliar visor 3D"
                                aria-label="Ampliar o contraer visor 3D"
                                class="pointer-events-auto ml-auto inline-flex size-8 items-center justify-center rounded-xs border border-[#FAF7EF]/30 bg-[#192315]/90 text-[#F4EFE4] transition-colors hover:bg-[#192315]"
                            >
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" x2="14" y1="3" y2="10"/><line x1="3" x2="10" y1="21" y2="14"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Ficha flotante al hacer clic en un objeto 3D con Raycaster --}}
                        <div data-bodega-inspector class="pointer-events-none absolute inset-x-3 bottom-3 z-20 hidden max-w-sm"></div>
                        @endif
                        <div class="pointer-events-none absolute inset-0 ring-1 ring-inset ring-black/10"></div>
                    </div>

                    {{-- Pie de escena + selector directo de cámaras fuera del encuadre --}}
                    <figcaption class="border-t border-[#192315]/14 bg-[#FAF7EF] px-4 py-3.5 sm:px-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span data-live-banner-title class="font-editorial text-base font-medium text-[#192315]">
                                {{ $bannerSection->title }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#595548]">
                                <svg class="size-3 shrink-0 text-[#A44A28]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="5 9 2 12 5 15"/><polyline points="9 5 12 2 15 5"/><polyline points="15 19 12 22 9 19"/><polyline points="19 9 22 12 19 15"/><line x1="2" x2="22" y1="12" y2="12"/><line x1="12" x2="12" y1="2" y2="22"/>
                                </svg>
                                <span data-bodega-hint data-live-banner-eyebrow>{{ $bannerSection->eyebrow ?: 'Mueve o arrastra la escena' }}</span>
                            </span>
                        </div>

                        @if($inPreview || $bannerSection->content)
                            <p data-live-banner-content class="mt-1.5 text-xs leading-5 text-[#595548] {{ $bannerSection->content ? '' : 'hidden' }}">{{ $bannerSection->content }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-[#192315]/10 pt-2.5">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5" role="group" aria-label="Explorar zonas 3D de la bodega">
                                @foreach([
                                    ['general', '00 General', true],
                                    ['estantes', '01 Estantes', false],
                                    ['frescos', '02 Frescos', false],
                                    ['mostrador', '03 Mostrador', false],
                                ] as [$key, $label, $activePreset])
                                    <button
                                        type="button"
                                        data-bodega-focus="{{ $key }}"
                                        aria-pressed="{{ $activePreset ? 'true' : 'false' }}"
                                        class="font-mono-num py-1 text-[11px] font-semibold tracking-wide"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>

                            @if($inPreview || ($sections['home']->active && filled($bannerSection->cta_label)))
                                <a href="{{ $bannerUrl }}" data-live-banner-cta @if($bannerExternal) target="_blank" rel="noopener noreferrer" @endif class="inline-flex items-center gap-1 border-b border-[#192315]/35 pb-0.5 text-[11px] font-semibold text-[#192315] transition-colors hover:border-[#A44A28] hover:text-[#A44A28] {{ $sections['home']->active && filled($bannerSection->cta_label) ? '' : 'hidden' }}">
                                    <span data-live-banner-cta-label>{{ $bannerSection->cta_label }}</span>
                                    <x-icon name="arrow-up-right" class="size-3" />
                                </a>
                            @endif
                        </div>
                    </figcaption>
                </figure>
                @endif
            </div>
        </section>
        @endif

        {{-- 2. IDENTIDAD Y OFICIO DE BARRIO (Pliego editorial con filetes) --}}
        @if($inPreview || $sections['about']->active)
        <section id="nosotros" data-preview-anchor="about" data-live-section="about" class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-24 {{ $sections['about']->active ? '' : 'hidden' }}">
            <div class="grid gap-10 lg:grid-cols-[.82fr_1.18fr] lg:gap-16" data-reveal>
                <div>
                    <p data-live-about-eyebrow class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#A44A28]">{{ $sections['about']->eyebrow ?: '01 · Sobre nosotros' }}</p>
                    <h2 data-live-about-title class="font-editorial mt-4 text-4xl font-medium leading-[1.08] tracking-tight text-[#192315] sm:text-5xl">
                        {{ $sections['about']->title }}
                    </h2>
                    @if($inPreview || $sections['about']->subtitle)
                        <p data-live-about-subtitle class="mt-4 max-w-sm text-sm leading-6 text-[#595548] {{ $sections['about']->subtitle ? '' : 'hidden' }}">{{ $sections['about']->subtitle }}</p>
                    @endif
                </div>

                <div class="flex flex-col justify-center">
                    <p data-live-about-content class="whitespace-pre-line font-editorial text-xl leading-[1.68] text-[#2D3327] sm:text-[1.35rem]">
                        {{ $sections['about']->content }}
                    </p>
                </div>
            </div>

            @php
                $aboutPillars = [
                    [
                        'num' => '01',
                        'tag' => 'Rotación diaria',
                        'title' => 'Abastecimiento cuidado',
                        'desc' => 'Trabajamos con proveedores seleccionados para sostener frescura y rotación diaria en cada categoría de tu hogar.',
                        'meta' => 'Proveedores locales',
                    ],
                    [
                        'num' => '02',
                        'tag' => 'Costo real',
                        'title' => 'Precios transparentes',
                        'desc' => 'Control ordenado de costos y márgenes justos para ofrecer valor real todos los días, sin sorpresas en mostrador.',
                        'meta' => 'Actualizado al día',
                    ],
                    [
                        'num' => '03',
                        'tag' => 'WhatsApp directo',
                        'title' => 'Atención cercana y ágil',
                        'desc' => 'Consulta nuestro stock publicado al instante y separa tu pedido directo por WhatsApp sin hacer largas colas.',
                        'meta' => 'Lista separada hoy',
                    ],
                    [
                        'num' => '04',
                        'tag' => 'Cero recargo',
                        'title' => 'Yape, Plin y Tarjetas',
                        'desc' => 'Aceptamos todas tus billeteras digitales, tarjetas Visa o Mastercard y efectivo en tienda al mismo precio publicado.',
                        'meta' => 'Pago inmediato',
                    ],
                    [
                        'num' => '05',
                        'tag' => 'Desde 7:00 a. m.',
                        'title' => 'Panadería y cosecha AM',
                        'desc' => 'Pan artesanal recién horneado, café tostado de Chanchamayo, queso fresco y miel pura seleccionada cada mañana.',
                        'meta' => 'Lote fresco AM',
                    ],
                    [
                        'num' => '06',
                        'tag' => 'Lunes a domingo',
                        'title' => 'Horario extendido de barrio',
                        'desc' => 'Abiertos de corrido todos los días de la semana para cubrir tu desayuno, almuerzo o cualquier compra de último minuto.',
                        'meta' => 'Atención diaria',
                    ],
                    [
                        'num' => '07',
                        'tag' => 'Para negocios',
                        'title' => 'Pedidos por volumen',
                        'desc' => 'Atendemos cafeterías, menús y oficinas vecinas con entregas coordinadas y surtido estable en abarrotes.',
                        'meta' => 'Atención preferente',
                    ],
                ];
            @endphp

            <div data-matrix-carousel data-reveal
                 class="relative mt-14 overflow-hidden border-y border-[#192315]/16 bg-[#EFE8D8]/65 py-6 sm:py-8">
                {{-- Sutil lluvia tipográfica Matrix en paleta verde bosque y terracota --}}
                <canvas data-matrix-rain aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

                {{-- Barra superior editorial de control del carrusel --}}
                <div class="relative z-10 mb-5 flex flex-wrap items-center justify-between gap-3 px-4 sm:px-6">
                    <div class="flex items-center gap-2.5">
                        <span class="size-2 rounded-full bg-[#263822]"></span>
                        <span class="font-mono-num text-[10px] font-semibold uppercase tracking-[0.2em] text-[#263822]">
                            Bodega en vivo · {{ count($aboutPillars) }} pilares
                        </span>
                        <span data-matrix-state class="font-mono-num hidden rounded-xs border border-[#192315]/15 bg-[#FAF7EF]/85 px-2 py-0.5 text-[10px] font-semibold text-[#595548] sm:inline-block">
                            Flujo activo
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="button" data-matrix-prev aria-label="Desplazar banner a la izquierda"
                                class="grid size-8 place-items-center rounded-xs border border-[#192315]/18 bg-[#FAF7EF] text-[#192315] transition-colors hover:border-[#192315] hover:bg-white">
                            <x-icon name="arrow-left" class="size-3.5" />
                        </button>
                        <button type="button" data-matrix-toggle aria-pressed="false"
                                class="font-mono-num inline-flex h-8 items-center rounded-xs border border-[#192315]/18 bg-[#FAF7EF] px-3 text-[10px] font-semibold uppercase tracking-wider text-[#192315] transition-colors hover:border-[#192315] hover:bg-white">
                            Pausar
                        </button>
                        <button type="button" data-matrix-next aria-label="Desplazar banner a la derecha"
                                class="grid size-8 place-items-center rounded-xs border border-[#192315]/18 bg-[#FAF7EF] text-[#192315] transition-colors hover:border-[#192315] hover:bg-white">
                            <x-icon name="arrow-right" class="size-3.5" />
                        </button>
                    </div>
                </div>

                {{-- Carrusel infinito con degradado lateral suave --}}
                <div data-matrix-viewport class="matrix-carousel-viewport relative z-10 cursor-grab touch-pan-y overflow-hidden select-none active:cursor-grabbing">
                    <div data-matrix-track class="matrix-carousel-track flex gap-4 pl-4 sm:gap-5 sm:pl-6">
                        @foreach($aboutPillars as $pillar)
                            <article class="group flex w-[288px] shrink-0 flex-col justify-between rounded-xs border border-[#192315]/18 bg-[#FAF7EF]/95 p-6 backdrop-blur-[2px] transition-colors duration-200 hover:border-[#A44A28]/55 hover:bg-white sm:w-81.25">
                                <div>
                                    <div class="flex items-center justify-between gap-2 border-b border-[#192315]/12 pb-3">
                                        <span class="font-mono-num text-xs font-semibold text-[#A44A28]">{{ $pillar['num'] }}</span>
                                        <span data-matrix-tag class="font-mono-num rounded-xs border border-[#263822]/20 bg-[#263822]/[0.07] px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-[#263822]">
                                            {{ $pillar['tag'] }}
                                        </span>
                                    </div>

                                    <h3 class="font-editorial mt-4 text-2xl font-medium leading-snug text-[#192315]">
                                        {{ $pillar['title'] }}
                                    </h3>
                                    <p class="mt-2.5 text-sm leading-6 text-[#595548]">
                                        {{ $pillar['desc'] }}
                                    </p>
                                </div>

                                <div class="mt-6 flex items-center justify-between border-t border-[#192315]/10 pt-3">
                                    <span class="font-mono-num text-[10px] font-semibold uppercase tracking-[0.16em] text-[#595548]">
                                        {{ $pillar['meta'] }}
                                    </span>
                                    <span class="size-1.5 rounded-full bg-[#A44A28]/70 transition-transform duration-200 group-hover:scale-150"></span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
        @endif

        {{-- 3. INTERLUDIO EDITORIAL EN TINTA VERDE BOSQUE + SELECCIÓN DESTACADA --}}
        <section class="relative overflow-hidden border-y border-[#192315]/15 bg-[#192315] text-[#F4EFE4]">
            <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div data-parallax-y="0.08" class="absolute -inset-6">
                    <img
                        src="{{ asset('images/bodega-peru.jpg') }}"
                        alt=""
                        loading="lazy"
                        decoding="async"
                        class="h-full w-full object-cover opacity-20"
                    >
                </div>
                <div class="absolute inset-0 bg-linear-to-r from-[#192315]/96 via-[#192315]/86 to-[#192315]/92"></div>
            </div>

            <div class="relative z-10 mx-auto grid max-w-7xl items-center gap-10 px-5 py-16 sm:px-8 lg:grid-cols-[1.2fr_.8fr] lg:py-20">
                <div data-reveal>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#D8B49A]">El ritmo de nuestra bodega</p>
                    <blockquote class="font-editorial mt-4 text-3xl font-normal leading-[1.28] text-[#F4EFE4] sm:text-4xl">
                        Desde el primer café de la mañana hasta la compra de último minuto, reunimos
                        <span class="italic text-[#D8B49A]">selección fresca</span>, precios claros y trato de barrio.
                    </blockquote>
                </div>

                @if($featuredProduct)
                    @php
                        $featuredSku = $featuredProduct->sku ?: 'SIN-SKU';
                        $featuredPriceText = 'S/ '.number_format((float) $featuredProduct->selling_price, 2);
                        $featuredWaMsg = "Hola Bodega Los Olivos, quiero pedir el producto: {$featuredProduct->name} (SKU: {$featuredSku}) - Precio: {$featuredPriceText} por {$featuredProduct->unit}. ¿Tienen disponibilidad para coordinar mi pedido?";
                        $featuredWaHref = $whatsappDigits ? 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode($featuredWaMsg) : '#contacto';
                    @endphp
                    <aside data-reveal style="--stagger: 1" class="border border-[#F4EFE4]/20 bg-[#FAF7EF] p-6 text-[#192315] sm:p-7">
                        <div class="flex items-center justify-between gap-2 border-b border-[#192315]/12 pb-3">
                            <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#A44A28]">Selección recomendada</span>
                            <span class="font-mono-num text-[11px] font-semibold text-[#263822]">{{ number_format((float) $featuredProduct->stock, 0) }} {{ $featuredProduct->unit }} disp.</span>
                        </div>
                        <p class="mt-4 text-[10px] font-bold uppercase tracking-[0.16em] text-[#595548]">{{ $featuredProduct->category }} · <span class="font-mono-num">{{ $featuredSku }}</span></p>
                        <h3 class="font-editorial mt-1 text-2xl font-medium text-[#192315]">{{ $featuredProduct->name }}</h3>
                        <div class="mt-5 flex items-end justify-between gap-4 border-t border-[#192315]/12 pt-4">
                            <div>
                                <span class="block text-[10px] uppercase tracking-[0.14em] text-[#595548]">Precio en tienda</span>
                                <span class="font-mono-num text-2xl font-semibold text-[#192315]">{{ $featuredPriceText }}</span>
                            </div>
                            <a href="{{ $featuredWaHref }}"
                               @if($whatsappDigits) target="_blank" rel="noopener noreferrer" @endif
                               data-whatsapp-order
                               data-wa-message="{{ $featuredWaMsg }}"
                               @if(! $whatsappDigits) data-inquire-product="{{ $featuredProduct->name }}" data-product-sku="{{ $featuredSku }}" @endif
                               class="editorial-btn-primary">
                                <span>Pedir</span>
                                <x-icon name="arrow-up-right" class="size-3.5" />
                            </a>
                        </div>
                    </aside>
                @else
                    <aside data-reveal style="--stagger: 1" class="border border-[#F4EFE4]/20 bg-[#F4EFE4]/8 p-6 backdrop-blur-sm sm:p-7">
                        <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#D8B49A]">Atención personalizada</p>
                        <h3 class="font-editorial mt-2 text-2xl font-medium text-[#F4EFE4]">Consulta disponibilidad al instante</h3>
                        <p class="mt-2.5 text-sm leading-6 text-[#D6D3C5]">Pregúntanos por abarrotes, bebidas y encargos del día sin esperar.</p>
                        <a href="#contacto" class="mt-5 inline-flex items-center gap-2 border-b border-[#D8B49A] pb-1 text-xs font-semibold text-[#F4EFE4] transition-colors hover:text-[#D8B49A]">
                            <span>Ir al formulario de pedido</span>
                            <x-icon name="arrow-right" class="size-3.5" />
                        </a>
                    </aside>
                @endif
            </div>
        </section>

        {{-- 4. CATÁLOGO VIVO (Retícula limpia de despensa con buscador y paginación) --}}
        @php
            $catalogPerPage = (int) ($catalogPerPage ?? 8);
            $catalogPage = (int) ($catalogPage ?? 1);
            $catalogQuery = (string) ($catalogQuery ?? '');
            $catalogCategory = (string) ($catalogCategory ?? 'all');
            $pagedProducts = $pagedProducts ?? $products->forPage($catalogPage, $catalogPerPage)->values();
            $catalogTotalFiltered = (int) ($catalogTotalFiltered ?? $products->count());
            $catalogTotalPages = (int) ($catalogTotalPages ?? max(1, (int) ceil($catalogTotalFiltered / $catalogPerPage)));
            $rangeStart = $catalogTotalFiltered > 0 ? (($catalogPage - 1) * $catalogPerPage) + 1 : 0;
            $rangeEnd = min($catalogTotalFiltered, $catalogPage * $catalogPerPage);
            $hasCatalogContent = $products->isNotEmpty() || (isset($categories) && $categories->isNotEmpty());
            $isCategorySoldOut = $pagedProducts->isEmpty() && $catalogQuery === '' && $catalogCategory !== 'all';
            $emptyCategoryWaMsg = $catalogCategory !== 'all'
                ? "Hola Bodega Los Olivos, quisiera consultar cuándo tendrán disponibilidad en la categoría {$catalogCategory}."
                : 'Hola Bodega Los Olivos, quisiera consultar disponibilidad de productos del día.';
            $emptyCategoryWaHref = $whatsappDigits ? 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode($emptyCategoryWaMsg) : '#contacto';
            $catalogJsonPayload = $products->values()->map(static function ($p, int $idx): array {
                return [
                    'idx' => $idx + 1,
                    'n' => (string) $p->name,
                    's' => (string) ($p->sku ?: 'SIN-SKU'),
                    'c' => (string) ($p->category ?: 'Despensa'),
                    'u' => (string) ($p->unit ?: 'unidad'),
                    'p' => 'S/ '.number_format((float) $p->selling_price, 2),
                    'l' => (float) $p->stock <= (float) $p->low_stock_at,
                    'i' => $p->image_url,
                ];
            })->all();
        @endphp
        <section id="productos"
                 data-preview-anchor="catalog"
                 data-catalog-root
                 data-per-page="{{ $catalogPerPage }}"
                 data-initial-page="{{ $catalogPage }}"
                 data-initial-category="{{ $catalogCategory }}"
                 data-initial-query="{{ $catalogQuery }}"
                 data-whatsapp-digits="{{ $whatsappDigits ?? '' }}"
                 data-in-preview="{{ $inPreview ? '1' : '0' }}"
                 class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-24">
            <div class="border-b border-[#192315]/14 pb-8" data-reveal>
                <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <h2 class="font-editorial text-4xl font-medium tracking-tight text-[#192315] sm:text-5xl">
                            Un vistazo a <span class="italic text-[#A44A28]">nuestra despensa</span>
                        </h2>
                        <p class="mt-2.5 text-sm text-[#595548]">
                            Precios claros actualizados directamente desde tienda. Toca una tarjeta para ver su foto o pídelo directo por WhatsApp.
                        </p>
                    </div>

                    @if($hasCatalogContent)
                        <form method="GET"
                              action="{{ route('home') }}#productos"
                              data-catalog-search-form
                              role="search"
                              class="w-full lg:max-w-md">
                            <input type="hidden" name="cat" value="{{ $catalogCategory }}" data-catalog-hidden-cat>
                            <label for="catalog-search-input" class="sr-only">Buscar productos en la despensa</label>
                            <div class="catalog-search-wrap">
                                <x-icon name="search" class="size-4 shrink-0 text-[#595548]" />
                                <input
                                    id="catalog-search-input"
                                    type="search"
                                    name="q"
                                    value="{{ $catalogQuery }}"
                                    data-catalog-search
                                    autocomplete="off"
                                    maxlength="80"
                                    placeholder="Buscar producto, categoría o SKU (ej. arroz, café, ABR-002)…"
                                    class="catalog-search-input"
                                >
                                <button
                                    type="button"
                                    data-catalog-search-clear
                                    aria-label="Limpiar búsqueda"
                                    title="Limpiar búsqueda"
                                    class="catalog-search-clear {{ $catalogQuery === '' ? 'hidden' : '' }}"
                                >
                                    <x-icon name="x" class="size-3.5" />
                                </button>
                                <button
                                    type="submit"
                                    class="shrink-0 rounded-xs bg-[#192315] px-3 py-1.5 text-[11px] font-semibold text-[#F4EFE4] transition-colors hover:bg-[#263822]"
                                >
                                    Buscar
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                @if($hasCatalogContent)
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                        @if(isset($categories) && $categories->isNotEmpty())
                            <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar por categoría">
                                <button type="button" data-category-filter="all" aria-pressed="{{ $catalogCategory === 'all' ? 'true' : 'false' }}" class="px-4 py-1.5 text-xs font-semibold">
                                    Todos
                                </button>
                                @foreach($categories as $category)
                                    <button type="button" data-category-filter="{{ $category }}" aria-pressed="{{ $catalogCategory === $category ? 'true' : 'false' }}" class="px-4 py-1.5 text-xs font-semibold">
                                        {{ $category }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <p data-catalog-summary class="font-mono-num text-[11px] font-semibold text-[#595548]" aria-live="polite">
                            @if($catalogTotalFiltered > 0)
                                Mostrando {{ $rangeStart }}–{{ $rangeEnd }} de {{ $catalogTotalFiltered }} {{ $catalogTotalFiltered === 1 ? 'producto' : 'productos' }}
                            @elseif($isCategorySoldOut)
                                {{ $catalogCategory }} · Agotado por el momento
                            @elseif($catalogQuery !== '')
                                Sin resultados para «{{ $catalogQuery }}»
                            @else
                                Despensa en reposición
                            @endif
                        </p>
                    </div>
                @endif
            </div>

            @if($hasCatalogContent)
                {{-- Skeleton loader mostrado brevemente al filtrar o cambiar de página --}}
                <div data-catalog-skeleton class="mt-10 hidden gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-hidden="true">
                    @for($s = 0; $s < 4; $s++)
                        <div class="flex flex-col justify-between rounded-xs border border-[#192315]/14 bg-[#FAF7EF] p-6">
                            <div>
                                <div class="flex items-center justify-between border-b border-[#192315]/10 pb-3">
                                    <span class="editorial-skeleton-bar h-3 w-7 rounded-xs"></span>
                                    <span class="editorial-skeleton-bar h-3 w-16 rounded-xs"></span>
                                </div>
                                <div class="editorial-skeleton-bar mt-5 h-2.5 w-20 rounded-xs"></div>
                                <div class="editorial-skeleton-bar mt-2.5 h-6 w-4/5 rounded-xs"></div>
                            </div>
                            <div class="mt-8 flex items-end justify-between border-t border-[#192315]/10 pt-4">
                                <div class="space-y-1.5">
                                    <div class="editorial-skeleton-bar h-5 w-16 rounded-xs"></div>
                                    <div class="editorial-skeleton-bar h-2.5 w-12 rounded-xs"></div>
                                </div>
                                <div class="editorial-skeleton-bar h-9 w-20 rounded-xs"></div>
                            </div>
                        </div>
                    @endfor
                </div>

                <svg class="hidden" aria-hidden="true"><defs><symbol id="pf-i-img" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></symbol><symbol id="pf-i-ext" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></symbol><symbol id="pf-i-wa" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9L3 21"/><path d="M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0v1a5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1"/></symbol></defs></svg>
                <div data-catalog-grid class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 {{ $pagedProducts->isEmpty() ? 'hidden' : '' }}">
@foreach($pagedProducts as $product)
@php
    $isLow = (float) $product->stock <= (float) $product->low_stock_at;
    $skuText = $product->sku ?: 'SIN-SKU';
    $priceFormatted = 'S/ '.number_format((float) $product->selling_price, 2);
    $waMessage = "Hola Bodega Los Olivos, quiero pedir el producto: {$product->name} (SKU: {$skuText}) - Precio: {$priceFormatted} por {$product->unit}. ¿Tienen disponibilidad para coordinar mi pedido?";
    $waHref = $whatsappDigits ? 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode($waMessage) : '#contacto';
    $cardNumber = (($catalogPage - 1) * $catalogPerPage) + $loop->index + 1;
@endphp
<article data-reveal data-product-card data-flip-card data-category="{{ $product->category }}" @if($inPreview) data-wa-message="{{ $waMessage }}" @endif tabindex="0" role="button" aria-expanded="false" aria-label="Ver fotografía de {{ $product->name }} ({{ $skuText }})" style="--stagger:{{ $loop->index % 4 }}" class="product-flip-card group focus:outline-none focus-visible:ring-2 focus-visible:ring-[#A44A28]">
<div class="product-flip-inner">
<div class="product-flip-face product-flip-front">
<div>
<div class="pf-top">
<span class="font-mono-num text-xs font-semibold text-[#595548]">{{ str_pad((string) $cardNumber, 2, '0', STR_PAD_LEFT) }}</span>
<span class="text-[11px] font-semibold {{ $isLow ? 'text-[#A44A28]' : 'text-[#263822]' }}">{{ $isLow ? 'Últimas unidades' : 'En stock' }}</span>
</div>
<div class="pf-meta">
<p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#595548]">{{ $product->category }}</p>
<span class="font-mono-num text-[10px] font-semibold text-[#595548]/80">{{ $skuText }}</span>
</div>
<h3 class="font-editorial mt-1.5 text-xl font-medium leading-snug text-[#192315]">{{ $product->name }}</h3>
<p class="pf-hint"><svg class="size-3.5" aria-hidden="true"><use href="#pf-i-img"/></svg><span>Toca la tarjeta para ver foto</span></p>
</div>
<div class="pf-foot">
<div>
<p class="font-mono-num text-xl font-semibold text-[#192315]">{{ $priceFormatted }}</p>
<p class="mt-0.5 text-[11px] text-[#595548]">por {{ $product->unit }}</p>
</div>
<a href="{{ $waHref }}" @if($whatsappDigits) target="_blank" rel="noopener noreferrer" @endif data-whatsapp-order data-no-flip @if(! $whatsappDigits) data-inquire-product="{{ $product->name }}" data-product-sku="{{ $skuText }}" @endif class="pf-btn-front"><span>Pedir</span><svg class="size-3.5" aria-hidden="true"><use href="#pf-i-ext"/></svg></a>
</div>
</div>
<div class="product-flip-face product-flip-back">
<div class="pf-img-wrap">
<img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" data-flip-src="{{ $product->image_url }}" alt="{{ $product->name }}" width="480" height="480" decoding="async" class="pf-img">
<span class="pf-badge-sku font-mono-num">SKU: {{ $skuText }}</span>
<span class="pf-badge-back">Volver ↺</span>
</div>
<div class="pf-back-foot">
<div class="min-w-0">
<p class="truncate font-editorial text-sm font-semibold text-[#192315]">{{ $product->name }}</p>
<p class="font-mono-num text-xs font-bold text-[#263822]">{{ $priceFormatted }} <span class="font-sans text-[10px] font-normal text-[#595548]">/ {{ $product->unit }}</span></p>
</div>
<a href="{{ $waHref }}" @if($whatsappDigits) target="_blank" rel="noopener noreferrer" @endif data-whatsapp-order data-no-flip @if(! $whatsappDigits) data-inquire-product="{{ $product->name }}" data-product-sku="{{ $skuText }}" @endif class="pf-btn-back"><svg class="size-3.5 text-[#EAE3D2]" aria-hidden="true"><use href="#pf-i-wa"/></svg><span>Pedir</span><svg class="size-3" aria-hidden="true"><use href="#pf-i-ext"/></svg></a>
</div>
</div>
</div>
</article>
@endforeach
                </div>

                {{-- Estado vacío: categoría temporalmente agotada o búsqueda sin coincidencias --}}
                <div data-catalog-empty class="mt-10 flex flex-col items-start justify-between gap-5 border border-[#192315]/16 bg-[#FAF7EF] p-8 sm:flex-row sm:items-center {{ $pagedProducts->isEmpty() ? '' : 'hidden' }}">
                    <div>
                        <p data-catalog-empty-eyebrow class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#A44A28]">
                            @if($isCategorySoldOut)
                                {{ $catalogCategory }} · Disponibilidad temporal
                            @elseif($catalogQuery !== '')
                                Sin coincidencias
                            @else
                                Disponibilidad temporal
                            @endif
                        </p>
                        <h3 data-catalog-empty-title class="font-editorial mt-1 text-2xl font-medium text-[#192315]">
                            @if($isCategorySoldOut)
                                Por el momento esta categoría está agotada
                            @elseif($catalogQuery !== '')
                                No encontramos productos para «{{ $catalogQuery }}»
                            @else
                                Por el momento estos productos están agotados
                            @endif
                        </h3>
                        <p data-catalog-empty-desc class="mt-1.5 max-w-xl text-sm text-[#595548]">
                            @if($isCategorySoldOut)
                                Este producto por el momento está agotado. Estamos reponiendo el stock en «{{ $catalogCategory }}»; puedes consultar disponibilidad por WhatsApp o revisar el resto de nuestra despensa.
                            @elseif($catalogQuery !== '')
                                Prueba con otro nombre, categoría o código SKU, o explora toda la despensa disponible.
                            @else
                                Este producto por el momento está agotado. Escríbenos directamente y te confirmamos reposición y precios del día al instante.
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a href="{{ $emptyCategoryWaHref }}"
                           @if($whatsappDigits) target="_blank" rel="noopener noreferrer" @endif
                           data-catalog-empty-wa
                           class="editorial-btn-secondary shrink-0 {{ ($isCategorySoldOut || ($pagedProducts->isEmpty() && $catalogQuery === '')) ? '' : 'hidden' }}">
                            <x-icon name="whatsapp" class="size-4 text-[#263822]" />
                            <span>Consultar reposición</span>
                        </a>
                        <button type="button" data-catalog-reset class="editorial-btn-primary shrink-0 {{ $products->isEmpty() ? 'hidden' : '' }}">
                            Ver todos los productos
                        </button>
                    </div>
                </div>

                {{-- Paginación editorial para mantener el Home ligero y ordenado --}}
                <nav data-catalog-pagination
                     aria-label="Paginación del catálogo"
                     class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-[#192315]/14 pt-6 sm:flex-row {{ $catalogTotalPages <= 1 ? 'hidden' : '' }}">
                    <p data-catalog-page-meta class="font-mono-num text-xs font-semibold text-[#595548]">
                        Página {{ $catalogPage }} de {{ $catalogTotalPages }} · {{ $catalogTotalFiltered }} {{ $catalogTotalFiltered === 1 ? 'producto' : 'productos' }}
                    </p>
                    <div data-catalog-page-controls class="flex flex-wrap items-center justify-center gap-1.5">
                        <a href="{{ route('home', array_filter(['q' => $catalogQuery ?: null, 'cat' => $catalogCategory !== 'all' ? $catalogCategory : null, 'page' => max(1, $catalogPage - 1)])) }}#productos"
                           data-catalog-page-btn="prev"
                           data-page-target="{{ max(1, $catalogPage - 1) }}"
                           aria-disabled="{{ $catalogPage <= 1 ? 'true' : 'false' }}"
                           class="catalog-page-btn">
                            ← Anterior
                        </a>
                        @for($p = 1; $p <= $catalogTotalPages; $p++)
                            <a href="{{ route('home', array_filter(['q' => $catalogQuery ?: null, 'cat' => $catalogCategory !== 'all' ? $catalogCategory : null, 'page' => $p])) }}#productos"
                               data-catalog-page-btn="{{ $p }}"
                               data-page-target="{{ $p }}"
                               @if($p === $catalogPage) aria-current="page" @endif
                               class="catalog-page-btn font-mono-num">
                                {{ $p }}
                            </a>
                        @endfor
                        <a href="{{ route('home', array_filter(['q' => $catalogQuery ?: null, 'cat' => $catalogCategory !== 'all' ? $catalogCategory : null, 'page' => min($catalogTotalPages, $catalogPage + 1)])) }}#productos"
                           data-catalog-page-btn="next"
                           data-page-target="{{ min($catalogTotalPages, $catalogPage + 1) }}"
                           aria-disabled="{{ $catalogPage >= $catalogTotalPages ? 'true' : 'false' }}"
                           class="catalog-page-btn">
                            Siguiente →
                        </a>
                    </div>
                </nav>

                <script type="application/json" data-catalog-json>{!! json_encode($catalogJsonPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) !!}</script>
            @else
                <div class="mt-10 flex flex-col items-start justify-between gap-5 border border-[#192315]/16 bg-[#FAF7EF] p-8 sm:flex-row sm:items-center" data-reveal>
                    <div>
                        <h3 class="font-editorial text-2xl font-medium text-[#192315]">Estamos actualizando nuestra despensa</h3>
                        <p class="mt-1.5 text-sm text-[#595548]">Escríbenos directamente y te confirmamos stock y precios del día al instante.</p>
                    </div>
                    <a href="#contacto" class="editorial-btn-primary shrink-0">Consultar disponibilidad</a>
                </div>
            @endif
        </section>

        {{-- 5. PREGUNTAS FRECUENTES (Filetes editoriales en arena cálida) --}}
        @if($inPreview || $sections['faq']->active)
            @php
                $faqLines = collect(preg_split('/\r\n|\r|\n/', (string) $sections['faq']->content))
                    ->map(fn ($line) => trim($line))
                    ->filter();
                $faqItems = $faqLines->map(function ($line) {
                    if (preg_match('/^((?:¿)?[^?]+\?)\s*(.+)$/u', $line, $m)) {
                        return ['q' => trim($m[1]), 'a' => trim($m[2])];
                    }
                    return null;
                })->filter()->values();
            @endphp
            <section id="preguntas" data-preview-anchor="faq" data-live-section="faq" class="border-y border-[#192315]/14 bg-[#EAE3D2] {{ $sections['faq']->active ? '' : 'hidden' }}">
                <div class="mx-auto grid max-w-7xl gap-12 px-5 py-20 sm:px-8 lg:grid-cols-[.82fr_1.18fr] lg:py-24">
                    <div data-reveal>
                        <p data-live-faq-eyebrow class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#A44A28]">{{ $sections['faq']->eyebrow ?: '03 · Orientación' }}</p>
                        <h2 data-live-faq-title class="font-editorial mt-3 text-4xl font-medium tracking-tight text-[#192315] sm:text-5xl">{{ $sections['faq']->title }}</h2>
                        <p data-live-faq-subtitle class="mt-4 max-w-sm text-sm leading-7 text-[#4C493E]">{{ $sections['faq']->subtitle ?: 'Respuestas claras sobre horarios, reservas y coordinación directa en tu barrio.' }}</p>

                        <ul class="mt-8 divide-y divide-[#192315]/12 border-y border-[#192315]/12">
                            @foreach([
                                ['01', 'Pedidos al instante sin cargos adicionales'],
                                ['02', 'Stock actualizado directamente desde tienda'],
                                ['03', 'Atención personalizada por WhatsApp'],
                            ] as [$n, $txt])
                                <li class="flex items-center gap-3.5 py-3 text-xs font-semibold text-[#192315]">
                                    <span class="font-mono-num text-[11px] font-semibold text-[#A44A28]">{{ $n }}</span>
                                    <span>{{ $txt }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if($faqItems->isNotEmpty())
                        <div data-live-faq-list class="divide-y divide-[#192315]/14 border-y border-[#192315]/14" data-reveal style="--stagger: 1">
                            @foreach($faqItems as $item)
                                <div class="faq-item transition-colors" data-open="{{ $loop->first ? 'true' : 'false' }}">
                                    <button type="button" data-faq-trigger aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                                        class="flex w-full items-center justify-between gap-4 py-5 text-left text-base font-medium text-[#192315] transition-colors hover:text-[#A44A28]">
                                        <span class="font-editorial text-xl">{{ $item['q'] }}</span>
                                        <span class="faq-chevron grid size-8 shrink-0 place-items-center text-[#192315] transition-transform duration-300">
                                            <x-icon name="chevron-down" class="size-4" />
                                        </span>
                                    </button>
                                    <div class="faq-answer">
                                        <div class="overflow-hidden">
                                            <p class="pb-5 pr-8 text-sm leading-7 text-[#4C493E]">{{ $item['a'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div data-live-faq-list class="border border-[#192315]/16 bg-[#FAF7EF] p-7" data-reveal>
                            <p class="whitespace-pre-line text-sm leading-8 text-[#4C493E]">{{ $sections['faq']->content }}</p>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- 6. NOTA DE PEDIDO Y CONTACTO DIRECTO --}}
        @if($inPreview || $sections['contact']->active)
        <section id="contacto" data-preview-anchor="contact" data-live-section="contact" class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:py-24 {{ $sections['contact']->active ? '' : 'hidden' }}">
            <div class="grid items-start gap-12 lg:grid-cols-[.9fr_1.1fr] lg:gap-16">
                <div data-reveal>
                    <p data-live-contact-eyebrow class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#A44A28]">{{ $sections['contact']->eyebrow ?: '04 · Contacto directo' }}</p>
                    <h2 data-live-contact-title class="font-editorial mt-3 text-4xl font-medium tracking-tight text-[#192315] sm:text-5xl">{{ $sections['contact']->title }}</h2>
                    @if($inPreview || $sections['contact']->subtitle)
                        <p data-live-contact-subtitle class="mt-3 text-xs font-semibold tracking-wide text-[#263822] {{ $sections['contact']->subtitle ? '' : 'hidden' }}">{{ $sections['contact']->subtitle }}</p>
                    @endif
                    <p data-live-contact-content class="mt-4 max-w-md whitespace-pre-line text-base leading-7 text-[#4C493E]">{{ $sections['contact']->content }}</p>

                    @if($inPreview || $whatsappDigits)
                        <div data-live-contact-wa-wrap class="mt-8 flex flex-wrap items-center gap-4 border-t border-[#192315]/14 pt-6 {{ $whatsappDigits ? '' : 'hidden' }}">
                            <a data-live-contact-wa-link href="{{ $whatsappDigits ? 'https://wa.me/'.$whatsappDigits : '#contacto' }}" target="_blank" rel="noopener" class="editorial-btn-primary">
                                <x-icon name="whatsapp" class="size-4" />
                                <span>Escríbenos por WhatsApp</span>
                                <x-icon name="arrow-up-right" class="size-4" />
                            </a>
                            <span data-live-contact-wa-digits class="font-mono-num text-xs font-semibold text-[#595548]">{{ $whatsappDigits ? '+'.$whatsappDigits : '' }}</span>
                        </div>
                    @endif
                </div>

                <form action="{{ route('contact.send') }}" method="POST" data-reveal style="--stagger: 1"
                      class="grid gap-5 border border-[#192315]/20 bg-[#FAF7EF] p-6 sm:p-8">
                    @csrf
                    <div class="border-b border-[#192315]/12 pb-4">
                        <h3 class="font-editorial text-2xl font-medium text-[#192315]">Envíanos tu consulta</h3>
                        <p class="mt-1 text-xs text-[#595548]">Te responderemos a la brevedad a tu WhatsApp o correo.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="text-xs font-semibold text-[#192315]">
                            Tu nombre
                            <input class="editorial-field mt-1.5"
                                   name="name"
                                   value="{{ old('name') }}"
                                   maxlength="160"
                                   pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñÀ-ÿ\s'\.\-]+"
                                   data-person-name="true"
                                   title="Ingresa solo letras para tu nombre (no se permiten números)"
                                   autocomplete="name"
                                   placeholder="Ej. Ana María"
                                   required>
                            <span class="mt-1 block text-[11px] font-normal text-[#595548]">Solo letras y espacios (sin números).</span>
                        </label>
                        <label class="text-xs font-semibold text-[#192315]">
                            WhatsApp (Perú +51)
                            <input class="editorial-field font-mono-num mt-1.5"
                                   name="phone"
                                   type="tel"
                                   value="{{ old('phone', '+51') }}"
                                   maxlength="12"
                                   pattern="\+519[0-9]{8}"
                                   inputmode="numeric"
                                   data-peru-phone="required"
                                   title="Ingresa un celular de Perú de 9 dígitos después de +51 (ej. +51987654321)"
                                   placeholder="+519XXXXXXXX"
                                   autocomplete="tel"
                                   required>
                            <span class="mt-1 block text-[11px] font-normal text-[#595548]">Solo números · Prefijo +51 fijo (9 dígitos).</span>
                        </label>
                    </div>
                    <label class="text-xs font-semibold text-[#192315]">
                        Correo (opcional)
                        <input class="editorial-field mt-1.5" name="email" type="email" value="{{ old('email') }}" maxlength="255" placeholder="tucorreo@ejemplo.com">
                    </label>
                    <label class="text-xs font-semibold text-[#192315]">
                        ¿En qué podemos ayudarte?
                        <textarea class="editorial-field mt-1.5 min-h-28 resize-y" name="message" maxlength="2000" placeholder="Cuéntanos qué productos buscas o tu consulta…" required>{{ old('message') }}</textarea>
                    </label>
                    @if($errors->any())
                        <p role="alert" class="rounded-xs border border-[#A44A28]/40 bg-[#A44A28]/10 px-3.5 py-2.5 text-xs font-semibold text-[#7A3217]">{{ $errors->first() }}</p>
                    @endif
                    <button type="submit" data-contact-submit class="editorial-btn-primary mt-1 w-full sm:w-fit disabled:cursor-not-allowed disabled:opacity-75">
                        <span data-submit-label data-live-contact-cta>{{ $sections['contact']->cta_label ?: 'Enviar consulta' }}</span>
                        <span data-submit-icon><x-icon name="send" class="size-4" /></span>
                        <svg data-submit-spinner class="editorial-spinner-ring hidden size-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9.5" stroke="rgba(244,239,228,0.28)" stroke-width="2.4" />
                            <path d="M12 2.5a9.5 9.5 0 0 1 9.5 9.5" stroke="#FAF7EF" stroke-width="2.4" stroke-linecap="round" />
                        </svg>
                    </button>
                </form>
            </div>
        </section>
        @endif
    </main>

    {{-- RIBBON TYPE 3D INTERACTIVO (Flotando encima del límite entre Contacto y Footer, transparente y z-30 sobre el footer) --}}
    @php
        $ribbonPhrases = [
            'BODEGA LOS OLIVOS · DESPENSA PERUANA · COSECHA DEL DÍA',
            'PEDIDOS DIRECTOS POR WHATSAPP · ATENCIÓN TODOS LOS DÍAS',
            'GRANOS ANDINOS · FRUTAS FRESCAS · PAN ARTESANAL',
            'YAPE, PLIN Y TARJETAS SIN RECARGO · TU BODEGA DE BARRIO',
        ];
    @endphp
    @if(! $inPreview)
    <div aria-label="Cinta interactiva Bodega Los Olivos"
         data-ribbon-type
         data-ribbon-phrases='@json($ribbonPhrases)'
         class="pointer-events-none relative z-30 -mb-18 w-full overflow-x-clip pt-3 sm:-mb-23 sm:pt-4 lg:-mb-26.25">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-5 pb-1 sm:px-8">
            <span data-ribbon-hint class="font-mono-num text-[10px] font-semibold uppercase tracking-[0.2em] text-[#7A351B]">
                Toca o arrastra la cinta
            </span>
            <span data-ribbon-status class="font-mono-num text-[10px] font-semibold text-[#595548]">
                1 / {{ count($ribbonPhrases) }}
            </span>
        </div>

        <div data-ribbon-canvas
             role="button"
             tabindex="0"
             aria-label="Cinta 3D interactiva: haz clic o arrastra para mover y cambiar mensaje"
             class="pointer-events-auto relative h-36 w-full cursor-grab touch-pan-y select-none active:cursor-grabbing focus:outline-none focus-visible:ring-2 focus-visible:ring-[#A44A28]/50 sm:h-46 lg:h-52.5">
            {{-- Skeleton shimmer hasta montar WebGL --}}
            <div data-ribbon-skeleton class="pointer-events-none absolute inset-x-0 top-1/2 mx-auto flex max-w-4xl -translate-y-1/2 items-center gap-3 px-6">
                <span class="editorial-skeleton-bar h-6 flex-1 rounded-xs"></span>
            </div>
        </div>

        {{-- Fallback sin WebGL / Accesibilidad --}}
        <div data-ribbon-fallback class="hidden px-5 py-6 text-center sm:px-8">
            <p class="font-editorial text-xl font-medium text-[#A44A28]">{{ $ribbonPhrases[0] }}</p>
        </div>
        <p class="sr-only">{{ implode(' — ', $ribbonPhrases) }}</p>
    </div>
    @endif

    @if($inPreview)
        <script>
            (function () {
                const safeHref = (url, fallback) => {
                    const raw = String(url || '').trim();
                    if (!raw) return fallback;
                    if (/^#[A-Za-z][\w-]*$/.test(raw) || /^\/(?!\/)[^\s]*$/.test(raw) || /^https?:\/\//i.test(raw)) {
                        return raw;
                    }
                    return fallback;
                };

                const parseFaq = (raw) => String(raw || '').split(/\r\n|\r|\n/).map((line) => {
                    const t = line.trim();
                    const m = t.match(/^((?:¿)?[^?]+\?)\s*(.+)$/);
                    return m ? { q: m[1].trim(), a: m[2].trim() } : null;
                }).filter(Boolean);

                const renderLiveFaq = (rawFaq) => {
                    const list = document.querySelector('[data-live-faq-list]');
                    if (!list) return;
                    const items = parseFaq(rawFaq);
                    list.replaceChildren();

                    if (!items.length) {
                        const fallback = document.createElement('p');
                        fallback.className = 'py-5 text-sm leading-7 text-[#4C493E] whitespace-pre-line';
                        fallback.textContent = String(rawFaq || '').trim() || 'Agrega preguntas frecuentes en el editor.';
                        list.appendChild(fallback);
                        return;
                    }

                    items.forEach((item, idx) => {
                        const wrap = document.createElement('div');
                        wrap.className = 'faq-item transition-colors';
                        wrap.dataset.open = idx === 0 ? 'true' : 'false';

                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'flex w-full items-center justify-between gap-4 py-5 text-left text-base font-medium text-[#192315] transition-colors hover:text-[#A44A28]';
                        btn.setAttribute('aria-expanded', idx === 0 ? 'true' : 'false');

                        const qSpan = document.createElement('span');
                        qSpan.className = 'font-editorial text-xl';
                        qSpan.textContent = item.q;
                        btn.appendChild(qSpan);

                        const chev = document.createElement('span');
                        chev.className = 'faq-chevron text-xs font-bold text-[#192315]';
                        chev.textContent = idx === 0 ? '−' : '+';
                        btn.appendChild(chev);

                        const ansWrap = document.createElement('div');
                        ansWrap.className = 'faq-answer';
                        const inner = document.createElement('div');
                        inner.className = 'overflow-hidden';
                        const ansP = document.createElement('p');
                        ansP.className = 'pb-5 pr-8 text-sm leading-7 text-[#4C493E]';
                        ansP.textContent = item.a;
                        inner.appendChild(ansP);
                        ansWrap.appendChild(inner);

                        btn.addEventListener('click', () => {
                            const open = wrap.dataset.open === 'true';
                            wrap.dataset.open = open ? 'false' : 'true';
                            btn.setAttribute('aria-expanded', open ? 'false' : 'true');
                            chev.textContent = open ? '+' : '−';
                        });

                        wrap.appendChild(btn);
                        wrap.appendChild(ansWrap);
                        list.appendChild(wrap);
                    });
                };

                window.addEventListener('message', (event) => {
                    if (event.origin !== window.location.origin || !event.data || typeof event.data !== 'object') {
                        return;
                    }

                    if (event.data.type === 'nexo-site-preview-scroll') {
                        const target = document.querySelector(`[data-preview-anchor="${event.data.anchor}"]`);
                        if (target) {
                            target.classList.remove('hidden');
                            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                        return;
                    }

                    if (event.data.type !== 'nexo-site-preview-sync' || !event.data.sections) {
                        return;
                    }

                    const s = event.data.sections;
                    const home = s.home || {};
                    const banner = s.banner || {};
                    const about = s.about || {};
                    const faq = s.faq || {};
                    const contact = s.contact || {};

                    // Hero & Banner visibility + fallback mirroring home.blade.php
                    const heroSection = document.querySelector('[data-hero-scene]');
                    const heroGrid = document.querySelector('[data-live-hero-grid]');
                    const bannerFig = document.querySelector('[data-live-banner-figure]');
                    const anyHero = Boolean(home.active || banner.active);
                    heroSection?.classList.toggle('hidden', !anyHero);

                    if (anyHero) {
                        const eff = home.active ? home : banner;
                        const eyebrowEl = document.querySelector('[data-live-hero-eyebrow]');
                        const titleEl = document.querySelector('[data-live-hero-title]');
                        const contentEl = document.querySelector('[data-live-hero-content]');
                        const ctaEl = document.querySelector('[data-live-hero-cta]');
                        const ctaLabelEl = document.querySelector('[data-live-hero-cta-label]');
                        const secEl = document.querySelector('[data-live-hero-secondary]');
                        const secLabelEl = document.querySelector('[data-live-hero-secondary-label]');

                        if (eyebrowEl) eyebrowEl.textContent = eff.eyebrow || 'Bodega Los Olivos · Atención diaria en tu barrio';
                        if (titleEl) titleEl.textContent = eff.title || 'Sin título';
                        if (contentEl) {
                            contentEl.textContent = eff.content || '';
                            contentEl.classList.toggle('hidden', !String(eff.content || '').trim());
                        }
                        if (ctaEl) ctaEl.href = safeHref(eff.ctaUrl, '#productos');
                        if (ctaLabelEl) ctaLabelEl.textContent = eff.ctaLabel || 'Explorar catálogo';

                        const showSecondary = Boolean(home.active && String(home.secondaryCtaLabel || '').trim());
                        if (secEl) {
                            secEl.classList.toggle('hidden', !showSecondary);
                            if (showSecondary) secEl.href = safeHref(home.secondaryCtaUrl, '#contacto');
                        }
                        if (secLabelEl && showSecondary) secLabelEl.textContent = home.secondaryCtaLabel;

                        if (heroGrid) {
                            heroGrid.classList.toggle('lg:grid-cols-[1.08fr_.92fr]', Boolean(banner.active));
                            heroGrid.classList.toggle('lg:gap-14', Boolean(banner.active));
                            heroGrid.classList.toggle('max-w-4xl', !banner.active);
                        }

                        bannerFig?.classList.toggle('hidden', !banner.active);
                        if (banner.active) {
                            const bTitle = document.querySelector('[data-live-banner-title]');
                            const bEyebrow = document.querySelector('[data-live-banner-eyebrow]');
                            const bContent = document.querySelector('[data-live-banner-content]');
                            const bCta = document.querySelector('[data-live-banner-cta]');
                            const bCtaLabel = document.querySelector('[data-live-banner-cta-label]');

                            if (bTitle) bTitle.textContent = banner.title || '';
                            if (bEyebrow) bEyebrow.textContent = banner.eyebrow || 'Mueve o arrastra la escena';
                            if (bContent) {
                                bContent.textContent = banner.content || '';
                                bContent.classList.toggle('hidden', !String(banner.content || '').trim());
                            }
                            const showBannerCta = Boolean(home.active && String(banner.ctaLabel || '').trim());
                            if (bCta) {
                                bCta.classList.toggle('hidden', !showBannerCta);
                                if (showBannerCta) bCta.href = safeHref(banner.ctaUrl, '#productos');
                            }
                            if (bCtaLabel && showBannerCta) bCtaLabel.textContent = banner.ctaLabel;
                        }
                    }

                    // About
                    const aboutSec = document.querySelector('[data-live-section="about"]');
                    aboutSec?.classList.toggle('hidden', !about.active);
                    const aboutEyebrow = document.querySelector('[data-live-about-eyebrow]');
                    const aboutTitle = document.querySelector('[data-live-about-title]');
                    const aboutSub = document.querySelector('[data-live-about-subtitle]');
                    const aboutContent = document.querySelector('[data-live-about-content]');
                    if (aboutEyebrow) aboutEyebrow.textContent = about.eyebrow || '01 · Sobre nosotros';
                    if (aboutTitle) aboutTitle.textContent = about.title || 'Sobre nosotros';
                    if (aboutSub) {
                        aboutSub.textContent = about.subtitle || '';
                        aboutSub.classList.toggle('hidden', !String(about.subtitle || '').trim());
                    }
                    if (aboutContent) aboutContent.textContent = about.content || '';

                    // FAQ
                    const faqSec = document.querySelector('[data-live-section="faq"]');
                    faqSec?.classList.toggle('hidden', !faq.active);
                    const faqEyebrow = document.querySelector('[data-live-faq-eyebrow]');
                    const faqTitle = document.querySelector('[data-live-faq-title]');
                    const faqSub = document.querySelector('[data-live-faq-subtitle]');
                    if (faqEyebrow) faqEyebrow.textContent = faq.eyebrow || '03 · Orientación';
                    if (faqTitle) faqTitle.textContent = faq.title || 'Preguntas frecuentes';
                    if (faqSub) faqSub.textContent = faq.subtitle || 'Respuestas claras sobre horarios, reservas y coordinación directa en tu barrio.';
                    renderLiveFaq(faq.content || '');

                    // Contact & Header WhatsApp
                    const contactSec = document.querySelector('[data-live-section="contact"]');
                    contactSec?.classList.toggle('hidden', !contact.active);
                    const cEyebrow = document.querySelector('[data-live-contact-eyebrow]');
                    const cTitle = document.querySelector('[data-live-contact-title]');
                    const cSub = document.querySelector('[data-live-contact-subtitle]');
                    const cContent = document.querySelector('[data-live-contact-content]');
                    const cCta = document.querySelector('[data-live-contact-cta]');
                    if (cEyebrow) cEyebrow.textContent = contact.eyebrow || '04 · Contacto directo';
                    if (cTitle) cTitle.textContent = contact.title || '¿Necesitas armar tu pedido de hoy?';
                    if (cSub) {
                        cSub.textContent = contact.subtitle || '';
                        cSub.classList.toggle('hidden', !String(contact.subtitle || '').trim());
                    }
                    if (cContent) cContent.textContent = contact.content || '';
                    if (cCta) cCta.textContent = contact.ctaLabel || 'Enviar consulta';

                    const waDigits = String(contact.whatsapp || '').replace(/\D+/g, '');
                    const waValid = /^519\d{8}$/.test(waDigits);
                    const headerWa = document.querySelector('[data-live-header-wa]');
                    const headerWaLbl = document.querySelector('[data-live-header-wa-label]');
                    if (headerWa) headerWa.href = waValid ? `https://wa.me/${waDigits}` : '#contacto';
                    if (headerWaLbl) headerWaLbl.textContent = waValid ? 'WhatsApp' : 'Contacto';

                    const cWaWrap = document.querySelector('[data-live-contact-wa-wrap]');
                    const cWaLink = document.querySelector('[data-live-contact-wa-link]');
                    const cWaDigits = document.querySelector('[data-live-contact-wa-digits]');
                    cWaWrap?.classList.toggle('hidden', !waValid);
                    if (cWaLink && waValid) cWaLink.href = `https://wa.me/${waDigits}`;
                    if (cWaDigits && waValid) cWaDigits.textContent = `+${waDigits}`;

                    document.querySelectorAll('[data-whatsapp-order]').forEach((link) => {
                        const msg = link.dataset.waMessage || link.closest('[data-wa-message]')?.dataset.waMessage || '';
                        link.href = waValid ? `https://wa.me/${waDigits}?text=${encodeURIComponent(msg)}` : '#contacto';
                    });

                    window.dispatchEvent(new CustomEvent('nexo:catalog-whatsapp-update', {
                        detail: { whatsappDigits: waValid ? waDigits : '' },
                    }));
                });

                window.parent?.postMessage({ type: 'nexo-site-preview-ready' }, window.location.origin);
            })();
        </script>
    @endif
@endsection

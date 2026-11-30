import './bootstrap';
import { initNiaChatbot } from './nia-chatbot';
import { initSiteChatbot } from './site-chatbot';

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* --------------------------------------------------------------------------
 * 0. Editorial Preloader & Top Progress Bar (Public Storefront Only)
 * -------------------------------------------------------------------------- */
const sitePreloader = document.querySelector('[data-site-preloader]');
if (sitePreloader) {
    const barEl = sitePreloader.querySelector('[data-preloader-bar]');
    const pctEl = sitePreloader.querySelector('[data-preloader-pct]');
    const labelEl = sitePreloader.querySelector('[data-preloader-label]');
    let pct = 18;
    let finished = false;

    const setProgress = (value, text) => {
        pct = Math.min(100, Math.max(pct, Math.round(value)));
        if (barEl) barEl.style.width = `${pct}%`;
        if (pctEl) pctEl.textContent = `${pct}%`;
        if (text && labelEl) labelEl.textContent = text;
    };

    const finishPreloader = () => {
        if (finished) return;
        finished = true;
        setProgress(100, '¡Listo para atenderte!');
        setTimeout(() => {
            sitePreloader.classList.add('is-done');
        }, prefersReducedMotion ? 0 : 140);
    };

    if (prefersReducedMotion) {
        finishPreloader();
    } else {
        setProgress(24);
        const startTs = performance.now();
        const trickle = setInterval(() => {
            if (finished || pct >= 88) {
                clearInterval(trickle);
                return;
            }
            setProgress(pct + Math.max(4, (90 - pct) * 0.25));
        }, 70);

        const triggerDone = () => {
            clearInterval(trickle);
            const elapsed = performance.now() - startTs;
            const minDisplayMs = 120;
            setTimeout(finishPreloader, Math.max(0, minDisplayMs - elapsed));
        };

        Promise.race([
            new Promise((resolve) => {
                if (document.readyState !== 'loading') resolve();
                else document.addEventListener('DOMContentLoaded', resolve, { once: true });
            }).then(() => Promise.race([
                document.fonts?.ready ?? Promise.resolve(),
                new Promise((resolve) => setTimeout(resolve, 260)),
            ])),
            new Promise((resolve) => setTimeout(resolve, 420)),
        ]).then(triggerDone);

        // Hard fail-safe so slow external resources never block reading
        setTimeout(() => {
            clearInterval(trickle);
            finishPreloader();
        }, 620);

        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                sitePreloader.classList.add('is-done');
            }
        });
    }
}

/* --------------------------------------------------------------------------
 * 1. Cinematic Scroll Reveals
 * -------------------------------------------------------------------------- */
const revealElements = Array.from(document.querySelectorAll('[data-reveal]'));

if (revealElements.length) {
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        revealElements.forEach((el) => el.classList.add('is-revealed'));
    } else {
        const revealItem = (el) => {
            if (!el.classList.contains('is-revealed')) {
                el.classList.add('is-revealed');
            }
        };

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        revealItem(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.06, rootMargin: '0px 0px -30px 0px' }
        );

        revealElements.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.95) {
                requestAnimationFrame(() => revealItem(el));
            } else {
                observer.observe(el);
            }
        });

        // Safety fallback so scrolled/printed/fast views never leave items hidden
        window.addEventListener('scroll', () => {
            revealElements.forEach((el) => {
                if (!el.classList.contains('is-revealed')) {
                    const rect = el.getBoundingClientRect();
                    if (rect.top <= window.innerHeight + 60) {
                        revealItem(el);
                        observer.unobserve(el);
                    }
                }
            });
        }, { passive: true });
    }
}

/* --------------------------------------------------------------------------
 * 2. Animated Financial & Metric Count-Up
 * -------------------------------------------------------------------------- */
function formatNumberWithCommas(value, decimals) {
    const fixed = Number(value).toFixed(decimals);
    const [intPart, decPart] = fixed.split('.');
    const withCommas = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return decimals > 0 ? `${withCommas}.${decPart}` : withCommas;
}

document.querySelectorAll('[data-countup]').forEach((el) => {
    const rawTarget = parseFloat(el.dataset.countup || '0');
    const prefix = el.dataset.prefix || '';
    const suffix = el.dataset.suffix || '';
    const decimals = parseInt(el.dataset.decimals || '0', 10);

    if (prefersReducedMotion || Number.isNaN(rawTarget) || rawTarget === 0) {
        el.textContent = `${prefix}${formatNumberWithCommas(rawTarget || 0, decimals)}${suffix}`;
        return;
    }

    const duration = 260;
    const start = performance.now();

    function tick(now) {
        const elapsed = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - elapsed, 3.2);
        const current = rawTarget * eased;
        el.textContent = `${prefix}${formatNumberWithCommas(current, decimals)}${suffix}`;

        if (elapsed < 1) {
            requestAnimationFrame(tick);
        } else {
            el.textContent = `${prefix}${formatNumberWithCommas(rawTarget, decimals)}${suffix}`;
        }
    }

    requestAnimationFrame(tick);
});

document.querySelectorAll('[data-bar-height]').forEach((bar) => {
    const height = parseFloat(bar.dataset.barHeight || '6');
    if (!Number.isNaN(height)) {
        bar.style.height = `${Math.min(100, Math.max(6, height))}%`;
    }
});

/* --------------------------------------------------------------------------
 * 3. Pointer Spotlight Tracking on Cards
 * -------------------------------------------------------------------------- */
if (!prefersReducedMotion && !document.body.classList.contains('admin-two-tone')) {
    document.addEventListener('pointermove', (event) => {
        const card = event.target.closest('.spotlight-card');
        if (!card) return;
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mx', `${event.clientX - rect.left}px`);
        card.style.setProperty('--my', `${event.clientY - rect.top}px`);
    }, { passive: true });
}

/* --------------------------------------------------------------------------
 * 4. 3D Perspective Hero Showcase Stage
 * -------------------------------------------------------------------------- */
document.querySelectorAll('.tilt-stage').forEach((stage) => {
    if (prefersReducedMotion || window.matchMedia('(pointer: coarse)').matches) return;

    let targetRx = 0;
    let targetRy = 0;
    let currentRx = 0;
    let currentRy = 0;
    let rafId = null;

    const animate = () => {
        currentRx += (targetRx - currentRx) * 0.12;
        currentRy += (targetRy - currentRy) * 0.12;
        stage.style.setProperty('--rx', `${currentRx.toFixed(2)}deg`);
        stage.style.setProperty('--ry', `${currentRy.toFixed(2)}deg`);

        if (Math.abs(targetRx - currentRx) > 0.02 || Math.abs(targetRy - currentRy) > 0.02) {
            rafId = requestAnimationFrame(animate);
        } else {
            rafId = null;
        }
    };

    stage.addEventListener('pointermove', (e) => {
        const rect = stage.getBoundingClientRect();
        const x = (e.clientX - rect.left) / rect.width;
        const y = (e.clientY - rect.top) / rect.height;
        targetRy = (x - 0.5) * 9;
        targetRx = (0.5 - y) * 9;
        stage.style.setProperty('--gx', `${(x * 100).toFixed(1)}%`);
        stage.style.setProperty('--gy', `${(y * 100).toFixed(1)}%`);
        if (!rafId) rafId = requestAnimationFrame(animate);
    });

    stage.addEventListener('pointerleave', () => {
        targetRx = 0;
        targetRy = 0;
        if (!rafId) rafId = requestAnimationFrame(animate);
    });
});

/* --------------------------------------------------------------------------
 * 4b. Interactive Movable Peruvian Bodega Stage & Scroll Parallax
 * -------------------------------------------------------------------------- */
document.querySelectorAll('[data-hero-scene]').forEach((hero) => {
    if (prefersReducedMotion || window.matchMedia('(pointer: coarse)').matches) return;
    const backdropImg = hero.querySelector('[data-hero-backdrop-img]');

    hero.addEventListener('pointermove', (e) => {
        const rect = hero.getBoundingClientRect();
        const nx = (e.clientX - rect.left) / rect.width;
        const ny = (e.clientY - rect.top) / rect.height;
        hero.style.setProperty('--hero-mx', `${(nx * 100).toFixed(1)}%`);
        hero.style.setProperty('--hero-my', `${(ny * 100).toFixed(1)}%`);
        if (backdropImg) {
            backdropImg.style.setProperty('--bg-px', `${((0.5 - nx) * 2.4).toFixed(2)}%`);
            backdropImg.style.setProperty('--bg-py', `${((0.5 - ny) * 1.8).toFixed(2)}%`);
        }
    }, { passive: true });
});

document.querySelectorAll('[data-bodega-stage]').forEach((stageEl) => {
    const viewport = stageEl.querySelector('[data-bodega-viewport]');
    const media = stageEl.querySelector('[data-bodega-img]');
    const hudNodes = stageEl.querySelectorAll('[data-bodega-hud]');
    const focusBtns = stageEl.querySelectorAll('[data-bodega-focus]');
    const hintLabel = stageEl.querySelector('[data-bodega-hint]');
    if (!viewport || !media) return;

    const is3dReady = () => stageEl.dataset.mode3d === 'ready';

    // Code-split Three.js loader deferred past initial paint so the storefront stays responsive
    if (viewport.dataset.modelUrl) {
        const boot3D = () => {
            import('./bodega-3d')
                .then(({ initBodega3DViewer }) => {
                    initBodega3DViewer(stageEl, { prefersReducedMotion });
                })
                .catch(() => {
                    const badge = stageEl.querySelector('[data-bodega-loading]');
                    if (badge) {
                        badge.classList.remove('inline-flex');
                        badge.classList.add('hidden');
                        badge.hidden = true;
                    }
                });
        };

        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(boot3D, { timeout: 350 });
        } else {
            window.setTimeout(boot3D, 120);
        }
    }

    const presets = {
        general: { x: 0, y: 0, scale: 1.14, hint: 'Mueve o arrastra la escena' },
        estantes: { x: 8.5, y: 1.2, scale: 1.28, hint: 'Estantería y granos andinos' },
        frescos: { x: -2.2, y: -4.2, scale: 1.26, hint: 'Frutas frescas y productos peruanos' },
        mostrador: { x: -7.5, y: -6.2, scale: 1.28, hint: 'Pan francés y mostrador del día' },
    };

    let activeFocus = 'general';
    let panX = 0;
    let panY = 0;
    let panScale = 1.14;
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let originPanX = 0;
    let originPanY = 0;

    const clamp = (val, min, max) => Math.min(max, Math.max(min, val));

    const applyTransform = (x, y, scale, hudX = 0, hudY = 0) => {
        media.style.setProperty('--pan-x', `${x.toFixed(2)}%`);
        media.style.setProperty('--pan-y', `${y.toFixed(2)}%`);
        media.style.setProperty('--pan-scale', scale.toFixed(2));
        hudNodes.forEach((node) => {
            node.style.setProperty('--hud-x', `${hudX.toFixed(1)}px`);
            node.style.setProperty('--hud-y', `${hudY.toFixed(1)}px`);
        });
    };

    const setActivePresetButton = (key) => {
        focusBtns.forEach((btn) => {
            const active = btn.dataset.bodegaFocus === key;
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    const goToPreset = (key) => {
        if (is3dReady()) return;
        const preset = presets[key] || presets.general;
        activeFocus = key;
        panX = preset.x;
        panY = preset.y;
        panScale = preset.scale;
        media.classList.toggle('is-idle', key === 'general' && !prefersReducedMotion);
        applyTransform(panX, panY, panScale, -panX * 0.45, -panY * 0.45);
        setActivePresetButton(key);
        if (hintLabel) hintLabel.textContent = preset.hint;
    };

    focusBtns.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            if (is3dReady()) return;
            e.stopPropagation();
            goToPreset(btn.dataset.bodegaFocus || 'general');
        });
    });

    if (!prefersReducedMotion) {
        viewport.addEventListener('pointerdown', (e) => {
            if (is3dReady() || e.target.closest('button')) return;
            isDragging = true;
            dragStartX = e.clientX;
            dragStartY = e.clientY;
            originPanX = panX;
            originPanY = panY;
            viewport.classList.add('is-dragging');
            media.classList.remove('is-idle');
            viewport.setPointerCapture?.(e.pointerId);
        });

        viewport.addEventListener('pointermove', (e) => {
            if (is3dReady()) return;
            const rect = viewport.getBoundingClientRect();
            if (isDragging) {
                const dxPct = ((e.clientX - dragStartX) / Math.max(rect.width, 1)) * 22;
                const dyPct = ((e.clientY - dragStartY) / Math.max(rect.height, 1)) * 18;
                panX = clamp(originPanX + dxPct, -10.5, 10.5);
                panY = clamp(originPanY + dyPct, -8, 8);
                panScale = 1.24;
                applyTransform(panX, panY, panScale, -panX * 0.4, -panY * 0.4);
                if (hintLabel) hintLabel.textContent = 'Explorando bodega';
                return;
            }

            if (e.pointerType !== 'mouse' || activeFocus !== 'general') return;
            const nx = (e.clientX - rect.left) / rect.width - 0.5;
            const ny = (e.clientY - rect.top) / rect.height - 0.5;
            viewport.classList.add('is-pointer-active');
            media.classList.remove('is-idle');
            panX = clamp(-nx * 13, -7.5, 7.5);
            panY = clamp(-ny * 10, -5.5, 5.5);
            panScale = 1.18;
            applyTransform(panX, panY, panScale, nx * 8, ny * 6);
        });

        const endDrag = (e) => {
            if (!isDragging) return;
            isDragging = false;
            viewport.classList.remove('is-dragging');
            viewport.releasePointerCapture?.(e.pointerId);
        };

        viewport.addEventListener('pointerup', endDrag);
        viewport.addEventListener('pointercancel', endDrag);

        viewport.addEventListener('pointerleave', () => {
            if (is3dReady()) return;
            viewport.classList.remove('is-pointer-active');
            if (!isDragging && activeFocus === 'general') {
                goToPreset('general');
            }
        });

        viewport.addEventListener('dblclick', (e) => {
            if (is3dReady() || e.target.closest('button')) return;
            goToPreset('general');
        });
    }
});

const parallaxItems = Array.from(document.querySelectorAll('[data-parallax-y]'));
if (parallaxItems.length && !prefersReducedMotion) {
    let parallaxTicking = false;
    const updateParallax = () => {
        const y = window.scrollY;
        parallaxItems.forEach((el) => {
            const factor = parseFloat(el.dataset.parallaxY || '0.12');
            const clampedOffset = Math.min(90, Math.max(-45, y * factor));
            el.style.transform = `translate3d(0, ${clampedOffset.toFixed(1)}px, 0)`;
        });
        parallaxTicking = false;
    };

    window.addEventListener('scroll', () => {
        if (!parallaxTicking) {
            parallaxTicking = true;
            requestAnimationFrame(updateParallax);
        }
    }, { passive: true });
    updateParallax();
}

/* --------------------------------------------------------------------------
 * 5. Scroll Progress Bar (Public Site)
 * -------------------------------------------------------------------------- */
const scrollProgress = document.getElementById('scroll-progress');
if (scrollProgress) {
    const updateProgress = () => {
        const scrollTop = window.scrollY;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = docHeight > 0 ? Math.min(Math.max(scrollTop / docHeight, 0), 1) : 0;
        scrollProgress.style.transform = `scaleX(${ratio})`;
    };
    window.addEventListener('scroll', updateProgress, { passive: true });
    updateProgress();
}

/* --------------------------------------------------------------------------
 * 6. Public Storefront Catalog Search, Category Filter, Pagination & Flip Cards
 * -------------------------------------------------------------------------- */
const BLANK_IMG_URI = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

const loadFlipCardImage = (card) => {
    const img = card?.querySelector('img[data-flip-src]');
    if (!img || img.dataset.flipLoaded === '1') return;
    const src = img.dataset.flipSrc;
    if (src) {
        img.src = src;
        img.dataset.flipLoaded = '1';
    }
};

const toggleFlipCard = (card) => {
    if (!card) return;
    loadFlipCardImage(card);
    const nextState = !card.classList.contains('is-flipped');
    card.classList.toggle('is-flipped', nextState);
    card.setAttribute('aria-expanded', nextState ? 'true' : 'false');
};

document.addEventListener('pointerover', (event) => {
    const card = event.target?.closest?.('[data-flip-card]');
    if (card) loadFlipCardImage(card);
}, { passive: true });

document.addEventListener('focusin', (event) => {
    const card = event.target?.closest?.('[data-flip-card]');
    if (card) loadFlipCardImage(card);
});

document.addEventListener('touchstart', (event) => {
    const card = event.target?.closest?.('[data-flip-card]');
    if (card) loadFlipCardImage(card);
}, { passive: true });

document.addEventListener('click', (event) => {
    const inquireBtn = event.target?.closest?.('[data-inquire-product]');
    if (inquireBtn) {
        const href = inquireBtn.getAttribute('href') || '';
        if (!/^https?:\/\/wa\.me\//i.test(href)) {
            event.preventDefault();
            const productName = inquireBtn.dataset.inquireProduct || '';
            const productSku = inquireBtn.dataset.productSku || '';
            const contactForm = document.getElementById('contacto');
            const messageField = contactForm?.querySelector('textarea[name="message"]');
            if (messageField) {
                const skuNote = productSku ? ` (SKU: ${productSku})` : '';
                messageField.value = `Hola, quiero pedir el producto "${productName}"${skuNote}. ¿Tienen disponibilidad?`;
                messageField.focus({ preventScroll: true });
            }
            if (contactForm) {
                const top = contactForm.getBoundingClientRect().top + window.scrollY - 76;
                window.scrollTo({ top: Math.max(0, top), behavior: prefersReducedMotion ? 'auto' : 'smooth' });
            }
            return;
        }
    }

    const card = event.target?.closest?.('[data-flip-card]');
    if (!card || event.target.closest('a, [data-no-flip]')) {
        return;
    }
    toggleFlipCard(card);
});

document.addEventListener('keydown', (event) => {
    const card = event.target?.closest?.('[data-flip-card]');
    if (!card || event.target.closest('a, [data-no-flip]')) {
        return;
    }
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        toggleFlipCard(card);
    }
});

const catalogRoot = document.querySelector('[data-catalog-root]');
if (catalogRoot) {
    const catalogJsonNode = catalogRoot.querySelector('[data-catalog-json]');
    const catalogGrid = catalogRoot.querySelector('[data-catalog-grid]');
    const catalogSkeleton = catalogRoot.querySelector('[data-catalog-skeleton]');
    const catalogEmpty = catalogRoot.querySelector('[data-catalog-empty]');
    const catalogEmptyEyebrow = catalogRoot.querySelector('[data-catalog-empty-eyebrow]');
    const catalogEmptyTitle = catalogRoot.querySelector('[data-catalog-empty-title]');
    const catalogEmptyDesc = catalogRoot.querySelector('[data-catalog-empty-desc]');
    const catalogEmptyWaBtn = catalogRoot.querySelector('[data-catalog-empty-wa]');
    const catalogSummary = catalogRoot.querySelector('[data-catalog-summary]');
    const catalogPagination = catalogRoot.querySelector('[data-catalog-pagination]');
    const catalogPageMeta = catalogRoot.querySelector('[data-catalog-page-meta]');
    const catalogPageControls = catalogRoot.querySelector('[data-catalog-page-controls]');
    const filterButtons = Array.from(catalogRoot.querySelectorAll('[data-category-filter]'));
    const searchForm = catalogRoot.querySelector('[data-catalog-search-form]');
    const searchInput = catalogRoot.querySelector('[data-catalog-search]');
    const searchClearBtn = catalogRoot.querySelector('[data-catalog-search-clear]');
    const hiddenCatInput = catalogRoot.querySelector('[data-catalog-hidden-cat]');
    const resetBtn = catalogRoot.querySelector('[data-catalog-reset]');

    const normalizeText = (value) =>
        String(value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();

    let allItems = [];
    if (catalogJsonNode) {
        try {
            const parsed = JSON.parse(catalogJsonNode.textContent || '[]');
            if (Array.isArray(parsed)) {
                allItems = parsed.map((item) => ({
                    ...item,
                    _search: normalizeText(`${item.n} ${item.s} ${item.c} ${item.u}`),
                }));
            }
        } catch {
            allItems = [];
        }
    }

    if ((allItems.length || filterButtons.length) && catalogGrid) {
        const perPage = Math.max(1, parseInt(catalogRoot.dataset.perPage || '8', 10) || 8);
        const inPreview = catalogRoot.dataset.inPreview === '1';
        let whatsappDigits = (catalogRoot.dataset.whatsappDigits || '').replace(/\D+/g, '');
        let activeCategory = catalogRoot.dataset.initialCategory || 'all';
        let activeQuery = (catalogRoot.dataset.initialQuery || '').trim();
        let currentPage = Math.max(1, parseInt(catalogRoot.dataset.initialPage || '1', 10) || 1);
        let debounceTimer = 0;
        let skeletonTimer = 0;

        const createSvgUse = (symbolId, className) => {
            const ns = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(ns, 'svg');
            svg.setAttribute('class', className);
            svg.setAttribute('aria-hidden', 'true');
            const use = document.createElementNS(ns, 'use');
            use.setAttribute('href', `#${symbolId}`);
            svg.appendChild(use);
            return svg;
        };

        const buildOrderLink = (item, waMessage, className, withWhatsappIcon) => {
            const a = document.createElement('a');
            const hasWa = whatsappDigits !== '';
            a.href = hasWa ? `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waMessage)}` : '#contacto';
            if (hasWa) {
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
            } else {
                a.dataset.inquireProduct = item.n;
                a.dataset.productSku = item.s;
            }
            a.dataset.whatsappOrder = '';
            a.dataset.noFlip = '';
            a.className = className;

            if (withWhatsappIcon) {
                a.appendChild(createSvgUse('pf-i-wa', 'size-3.5 text-[#EAE3D2]'));
            }
            const label = document.createElement('span');
            label.textContent = 'Pedir';
            a.appendChild(label);
            a.appendChild(createSvgUse('pf-i-ext', withWhatsappIcon ? 'size-3' : 'size-3.5'));
            return a;
        };

        const buildCardNode = (item, displayIndex, staggerIndex) => {
            const waMessage = `Hola Bodega Los Olivos, quiero pedir el producto: ${item.n} (SKU: ${item.s}) - Precio: ${item.p} por ${item.u}. ¿Tienen disponibilidad para coordinar mi pedido?`;

            const article = document.createElement('article');
            article.dataset.reveal = '';
            article.dataset.productCard = '';
            article.dataset.flipCard = '';
            article.dataset.category = item.c;
            if (inPreview) {
                article.dataset.waMessage = waMessage;
            }
            article.tabIndex = 0;
            article.setAttribute('role', 'button');
            article.setAttribute('aria-expanded', 'false');
            article.setAttribute('aria-label', `Ver fotografía de ${item.n} (${item.s})`);
            article.style.setProperty('--stagger', String(staggerIndex % 4));
            article.className = 'product-flip-card group is-revealed focus:outline-none focus-visible:ring-2 focus-visible:ring-[#A44A28]';

            const inner = document.createElement('div');
            inner.className = 'product-flip-inner';

            // Front face
            const front = document.createElement('div');
            front.className = 'product-flip-face product-flip-front';

            const frontBody = document.createElement('div');
            const topRow = document.createElement('div');
            topRow.className = 'pf-top';

            const numSpan = document.createElement('span');
            numSpan.className = 'font-mono-num text-xs font-semibold text-[#595548]';
            numSpan.textContent = String(displayIndex).padStart(2, '0');
            topRow.appendChild(numSpan);

            const stockSpan = document.createElement('span');
            stockSpan.className = `text-[11px] font-semibold ${item.l ? 'text-[#A44A28]' : 'text-[#263822]'}`;
            stockSpan.textContent = item.l ? 'Últimas unidades' : 'En stock';
            topRow.appendChild(stockSpan);
            frontBody.appendChild(topRow);

            const metaRow = document.createElement('div');
            metaRow.className = 'pf-meta';

            const catP = document.createElement('p');
            catP.className = 'text-[10px] font-bold uppercase tracking-[0.16em] text-[#595548]';
            catP.textContent = item.c;
            metaRow.appendChild(catP);

            const skuSpan = document.createElement('span');
            skuSpan.className = 'font-mono-num text-[10px] font-semibold text-[#595548]/80';
            skuSpan.textContent = item.s;
            metaRow.appendChild(skuSpan);
            frontBody.appendChild(metaRow);

            const titleH3 = document.createElement('h3');
            titleH3.className = 'font-editorial mt-1.5 text-xl font-medium leading-snug text-[#192315]';
            titleH3.textContent = item.n;
            frontBody.appendChild(titleH3);

            const hintP = document.createElement('p');
            hintP.className = 'pf-hint';
            hintP.appendChild(createSvgUse('pf-i-img', 'size-3.5'));
            const hintText = document.createElement('span');
            hintText.textContent = 'Toca la tarjeta para ver foto';
            hintP.appendChild(hintText);
            frontBody.appendChild(hintP);
            front.appendChild(frontBody);

            const foot = document.createElement('div');
            foot.className = 'pf-foot';

            const priceBox = document.createElement('div');
            const priceP = document.createElement('p');
            priceP.className = 'font-mono-num text-xl font-semibold text-[#192315]';
            priceP.textContent = item.p;
            priceBox.appendChild(priceP);

            const unitP = document.createElement('p');
            unitP.className = 'mt-0.5 text-[11px] text-[#595548]';
            unitP.textContent = `por ${item.u}`;
            priceBox.appendChild(unitP);
            foot.appendChild(priceBox);
            foot.appendChild(buildOrderLink(item, waMessage, 'pf-btn-front', false));
            front.appendChild(foot);

            // Back face
            const back = document.createElement('div');
            back.className = 'product-flip-face product-flip-back';

            const imgWrap = document.createElement('div');
            imgWrap.className = 'pf-img-wrap';

            const img = document.createElement('img');
            img.src = BLANK_IMG_URI;
            img.dataset.flipSrc = item.i;
            img.alt = item.n;
            img.width = 480;
            img.height = 480;
            img.decoding = 'async';
            img.className = 'pf-img';
            imgWrap.appendChild(img);

            const skuBadge = document.createElement('span');
            skuBadge.className = 'pf-badge-sku font-mono-num';
            skuBadge.textContent = `SKU: ${item.s}`;
            imgWrap.appendChild(skuBadge);

            const backBadge = document.createElement('span');
            backBadge.className = 'pf-badge-back';
            backBadge.textContent = 'Volver ↺';
            imgWrap.appendChild(backBadge);
            back.appendChild(imgWrap);

            const backFoot = document.createElement('div');
            backFoot.className = 'pf-back-foot';

            const backInfo = document.createElement('div');
            backInfo.className = 'min-w-0';

            const backTitle = document.createElement('p');
            backTitle.className = 'truncate font-editorial text-sm font-semibold text-[#192315]';
            backTitle.textContent = item.n;
            backInfo.appendChild(backTitle);

            const backPrice = document.createElement('p');
            backPrice.className = 'font-mono-num text-xs font-bold text-[#263822]';
            backPrice.textContent = `${item.p} `;
            const backUnit = document.createElement('span');
            backUnit.className = 'font-sans text-[10px] font-normal text-[#595548]';
            backUnit.textContent = `/ ${item.u}`;
            backPrice.appendChild(backUnit);
            backInfo.appendChild(backPrice);

            backFoot.appendChild(backInfo);
            backFoot.appendChild(buildOrderLink(item, waMessage, 'pf-btn-back', true));
            back.appendChild(backFoot);

            inner.appendChild(front);
            inner.appendChild(back);
            article.appendChild(inner);
            return article;
        };

        const buildPageRange = (page, totalPages) => {
            if (totalPages <= 7) {
                return Array.from({ length: totalPages }, (_, i) => i + 1);
            }
            const pages = [1];
            const start = Math.max(2, page - 1);
            const end = Math.min(totalPages - 1, page + 1);
            if (start > 2) pages.push('…');
            for (let p = start; p <= end; p++) pages.push(p);
            if (end < totalPages - 1) pages.push('…');
            pages.push(totalPages);
            return pages;
        };

        const getFilteredItems = () => {
            const tokens = normalizeText(activeQuery).split(/\s+/).filter(Boolean);
            return allItems.filter((item) => {
                if (activeCategory !== 'all' && item.c !== activeCategory) {
                    return false;
                }
                for (let i = 0; i < tokens.length; i++) {
                    if (!item._search.includes(tokens[i])) {
                        return false;
                    }
                }
                return true;
            });
        };

        const renderPagination = (page, totalPages, totalItems) => {
            if (!catalogPagination || !catalogPageControls) return;

            if (totalPages <= 1) {
                catalogPagination.classList.add('hidden');
                return;
            }

            catalogPagination.classList.remove('hidden');
            if (catalogPageMeta) {
                catalogPageMeta.textContent = `Página ${page} de ${totalPages} · ${totalItems} ${totalItems === 1 ? 'producto' : 'productos'}`;
            }

            const frag = document.createDocumentFragment();

            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'catalog-page-btn';
            prevBtn.dataset.pageTarget = String(Math.max(1, page - 1));
            prevBtn.disabled = page <= 1;
            prevBtn.textContent = '← Anterior';
            frag.appendChild(prevBtn);

            buildPageRange(page, totalPages).forEach((entry) => {
                if (entry === '…') {
                    const dots = document.createElement('span');
                    dots.className = 'px-1.5 text-xs font-semibold text-[#595548]';
                    dots.textContent = '…';
                    frag.appendChild(dots);
                    return;
                }
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'catalog-page-btn font-mono-num';
                btn.dataset.pageTarget = String(entry);
                btn.textContent = String(entry);
                if (entry === page) {
                    btn.setAttribute('aria-current', 'page');
                }
                frag.appendChild(btn);
            });

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'catalog-page-btn';
            nextBtn.dataset.pageTarget = String(Math.min(totalPages, page + 1));
            nextBtn.disabled = page >= totalPages;
            nextBtn.textContent = 'Siguiente →';
            frag.appendChild(nextBtn);

            catalogPageControls.replaceChildren(frag);
        };

        const syncCategoryButtons = () => {
            filterButtons.forEach((btn) => {
                btn.setAttribute('aria-pressed', btn.dataset.categoryFilter === activeCategory ? 'true' : 'false');
            });
            if (hiddenCatInput) {
                hiddenCatInput.value = activeCategory;
            }
        };

        const renderCatalog = ({ withSkeleton = false, scrollIntoView = false } = {}) => {
            const filtered = getFilteredItems();
            const totalItems = filtered.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / perPage));
            currentPage = Math.max(1, Math.min(currentPage, totalPages));

            const startIdx = (currentPage - 1) * perPage;
            const slice = filtered.slice(startIdx, startIdx + perPage);

            if (searchClearBtn) {
                searchClearBtn.classList.toggle('hidden', activeQuery === '');
            }

            const paint = () => {
                if (totalItems === 0) {
                    catalogGrid.replaceChildren();
                    catalogGrid.classList.add('hidden');
                    catalogGrid.classList.remove('grid');
                    catalogEmpty?.classList.remove('hidden');

                    const isCategorySoldOut = activeQuery === '' && activeCategory !== 'all';
                    const isAllSoldOut = activeQuery === '' && activeCategory === 'all';

                    if (isCategorySoldOut) {
                        if (catalogEmptyEyebrow) catalogEmptyEyebrow.textContent = `${activeCategory} · Disponibilidad temporal`;
                        if (catalogEmptyTitle) catalogEmptyTitle.textContent = 'Por el momento esta categoría está agotada';
                        if (catalogEmptyDesc) {
                            catalogEmptyDesc.textContent = `Este producto por el momento está agotado. Estamos reponiendo el stock en «${activeCategory}»; puedes consultar disponibilidad por WhatsApp o revisar el resto de nuestra despensa.`;
                        }
                        if (catalogSummary) catalogSummary.textContent = `${activeCategory} · Agotado por el momento`;
                    } else if (isAllSoldOut) {
                        if (catalogEmptyEyebrow) catalogEmptyEyebrow.textContent = 'Disponibilidad temporal';
                        if (catalogEmptyTitle) catalogEmptyTitle.textContent = 'Por el momento estos productos están agotados';
                        if (catalogEmptyDesc) {
                            catalogEmptyDesc.textContent = 'Este producto por el momento está agotado. Escríbenos directamente y te confirmamos reposición y precios del día al instante.';
                        }
                        if (catalogSummary) catalogSummary.textContent = 'Despensa en reposición';
                    } else {
                        if (catalogEmptyEyebrow) catalogEmptyEyebrow.textContent = 'Sin coincidencias';
                        if (catalogEmptyTitle) {
                            const suffix = ` para «${activeQuery}»${activeCategory !== 'all' ? ` en ${activeCategory}` : ''}`;
                            catalogEmptyTitle.textContent = `No encontramos productos${suffix}`;
                        }
                        if (catalogEmptyDesc) {
                            catalogEmptyDesc.textContent = 'Prueba con otro nombre, categoría o código SKU, o explora toda la despensa disponible.';
                        }
                        if (catalogSummary) catalogSummary.textContent = `0 resultados para «${activeQuery}»`;
                    }

                    if (catalogEmptyWaBtn) {
                        const showWa = isCategorySoldOut || isAllSoldOut;
                        catalogEmptyWaBtn.classList.toggle('hidden', !showWa);
                        if (showWa) {
                            const msg = isCategorySoldOut
                                ? `Hola Bodega Los Olivos, quisiera consultar cuándo tendrán disponibilidad en la categoría ${activeCategory}.`
                                : 'Hola Bodega Los Olivos, quisiera consultar disponibilidad de productos del día.';
                            if (whatsappDigits) {
                                catalogEmptyWaBtn.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(msg)}`;
                                catalogEmptyWaBtn.target = '_blank';
                                catalogEmptyWaBtn.rel = 'noopener noreferrer';
                            } else {
                                catalogEmptyWaBtn.href = '#contacto';
                                catalogEmptyWaBtn.removeAttribute('target');
                                catalogEmptyWaBtn.removeAttribute('rel');
                            }
                        }
                    }

                    if (resetBtn) {
                        resetBtn.classList.toggle('hidden', allItems.length === 0);
                    }
                } else {
                    const frag = document.createDocumentFragment();
                    slice.forEach((item, idx) => {
                        frag.appendChild(buildCardNode(item, startIdx + idx + 1, idx));
                    });
                    catalogGrid.replaceChildren(frag);
                    catalogEmpty?.classList.add('hidden');
                    catalogGrid.classList.remove('hidden');
                    catalogGrid.classList.add('grid');

                    if (catalogSummary) {
                        const rangeStart = startIdx + 1;
                        const rangeEnd = startIdx + slice.length;
                        const label = totalItems === 1 ? 'producto' : 'productos';
                        const queryNote = activeQuery ? ` para «${activeQuery}»` : '';
                        catalogSummary.textContent = `Mostrando ${rangeStart}–${rangeEnd} de ${totalItems} ${label}${queryNote}`;
                    }
                }

                renderPagination(currentPage, totalPages, totalItems);

                if (scrollIntoView) {
                    const rect = catalogRoot.getBoundingClientRect();
                    if (rect.top < 20 || rect.top > window.innerHeight * 0.45) {
                        const top = rect.top + window.scrollY - 76;
                        window.scrollTo({ top: Math.max(0, top), behavior: prefersReducedMotion ? 'auto' : 'smooth' });
                    }
                }
            };

            clearTimeout(skeletonTimer);
            if (withSkeleton && !prefersReducedMotion && catalogSkeleton) {
                catalogEmpty?.classList.add('hidden');
                catalogGrid.classList.add('hidden');
                catalogGrid.classList.remove('grid');
                catalogSkeleton.classList.remove('hidden');
                catalogSkeleton.classList.add('grid');

                skeletonTimer = window.setTimeout(() => {
                    catalogSkeleton.classList.add('hidden');
                    catalogSkeleton.classList.remove('grid');
                    paint();
                }, 75);
            } else {
                catalogSkeleton?.classList.add('hidden');
                catalogSkeleton?.classList.remove('grid');
                paint();
            }
        };

        filterButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                activeCategory = btn.dataset.categoryFilter || 'all';
                currentPage = 1;
                syncCategoryButtons();
                renderCatalog({ withSkeleton: true, scrollIntoView: false });
            });
        });

        if (searchForm) {
            searchForm.addEventListener('submit', (event) => {
                event.preventDefault();
                clearTimeout(debounceTimer);
                activeQuery = (searchInput?.value || '').trim();
                currentPage = 1;
                renderCatalog({ withSkeleton: false, scrollIntoView: false });
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                const nextQuery = searchInput.value.trim();
                if (searchClearBtn) {
                    searchClearBtn.classList.toggle('hidden', nextQuery === '');
                }
                clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(() => {
                    activeQuery = nextQuery;
                    currentPage = 1;
                    renderCatalog({ withSkeleton: false, scrollIntoView: false });
                }, 80);
            });

            searchInput.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && searchInput.value !== '') {
                    event.preventDefault();
                    searchInput.value = '';
                    activeQuery = '';
                    currentPage = 1;
                    renderCatalog({ withSkeleton: false, scrollIntoView: false });
                }
            });
        }

        searchClearBtn?.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            activeQuery = '';
            currentPage = 1;
            renderCatalog({ withSkeleton: false, scrollIntoView: false });
        });

        resetBtn?.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            activeQuery = '';
            activeCategory = 'all';
            currentPage = 1;
            syncCategoryButtons();
            renderCatalog({ withSkeleton: false, scrollIntoView: false });
        });

        catalogPageControls?.addEventListener('click', (event) => {
            const target = event.target?.closest?.('[data-page-target]');
            if (!target || target.disabled || target.getAttribute('aria-disabled') === 'true') {
                return;
            }
            event.preventDefault();
            const nextPage = parseInt(target.dataset.pageTarget || '1', 10);
            if (!Number.isNaN(nextPage) && nextPage !== currentPage) {
                currentPage = nextPage;
                renderCatalog({ withSkeleton: true, scrollIntoView: true });
            }
        });

        window.addEventListener('nexo:catalog-whatsapp-update', (event) => {
            whatsappDigits = String(event.detail?.whatsappDigits || '').replace(/\D+/g, '');
        });
    }
}

const publicContactForm = document.querySelector('#contacto form[action]');
if (publicContactForm) {
    publicContactForm.addEventListener('submit', () => {
        const submitBtn = publicContactForm.querySelector('[data-contact-submit]');
        const label = submitBtn?.querySelector('[data-submit-label]');
        const icon = submitBtn?.querySelector('[data-submit-icon]');
        const spinner = submitBtn?.querySelector('[data-submit-spinner]');
        if (submitBtn) {
            submitBtn.disabled = true;
            if (label) label.textContent = 'Enviando consulta…';
            icon?.classList.add('hidden');
            spinner?.classList.remove('hidden');
        }
    });
}

/* --------------------------------------------------------------------------
 * 7. Interactive FAQ Accordion
 * -------------------------------------------------------------------------- */
document.querySelectorAll('[data-faq-trigger]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const item = trigger.closest('.faq-item');
        if (!item) return;
        const isOpen = item.dataset.open === 'true';

        // Close siblings smoothly
        document.querySelectorAll('.faq-item').forEach((other) => {
            other.dataset.open = 'false';
            other.querySelector('[data-faq-trigger]')?.setAttribute('aria-expanded', 'false');
        });

        item.dataset.open = isOpen ? 'false' : 'true';
        trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
    });
});

/* --------------------------------------------------------------------------
 * 8. NIA Local Assistant & Storefront Client Chatbot
 * -------------------------------------------------------------------------- */
const bootChatbots = () => {
    initNiaChatbot();
    initSiteChatbot();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootChatbots);
} else {
    bootChatbots();
}

/* --------------------------------------------------------------------------
 * 9. Live Product Pricing Preview Calculator
 * -------------------------------------------------------------------------- */
const priceCalcForm = document.querySelector('[data-price-calc]');
if (priceCalcForm) {
    const costInput = priceCalcForm.querySelector('[name="cost"]');
    const expenseInput = priceCalcForm.querySelector('[name="unit_expense"]');
    const marginInput = priceCalcForm.querySelector('[name="margin"]');
    const outPrice = document.getElementById('calc-selling-price');
    const outCost = document.getElementById('calc-total-cost');
    const outProfit = document.getElementById('calc-unit-profit');
    const outBar = document.getElementById('calc-margin-bar');

    const updatePriceCalc = () => {
        const cost = Math.max(0, parseFloat(costInput?.value || '0') || 0);
        const expense = Math.max(0, parseFloat(expenseInput?.value || '0') || 0);
        const margin = Math.min(95, Math.max(0, parseFloat(marginInput?.value || '0') || 0));
        const totalCost = cost + expense;
        const suggested = margin < 100 ? totalCost / (1 - margin / 100) : totalCost;
        const unitProfit = suggested - totalCost;

        if (outCost) outCost.textContent = `S/ ${totalCost.toFixed(2)}`;
        if (outPrice) outPrice.textContent = `S/ ${suggested.toFixed(2)}`;
        if (outProfit) outProfit.textContent = `S/ ${unitProfit.toFixed(2)}`;
        if (outBar) outBar.style.width = `${Math.min(100, Math.max(4, margin))}%`;
    };

    [costInput, expenseInput, marginInput].forEach((el) => el?.addEventListener('input', updatePriceCalc));
    updatePriceCalc();
}

/* --------------------------------------------------------------------------
 * 10. Live Sale Preview Calculator
 * -------------------------------------------------------------------------- */
const saleCalcForm = document.querySelector('[data-sale-calc]');
if (saleCalcForm) {
    const productSelect = saleCalcForm.querySelector('[name="product_id"]');
    const qtyInput = saleCalcForm.querySelector('[name="quantity"]');
    const priceInput = saleCalcForm.querySelector('[name="unit_price"]');
    const outTotal = document.getElementById('sale-preview-total');
    const outStock = document.getElementById('sale-preview-stock');
    const outWarning = document.getElementById('sale-stock-warning');

    const updateSaleCalc = () => {
        const opt = productSelect?.selectedOptions?.[0];
        if (!opt) return;
        const basePrice = parseFloat(opt.dataset.price || '0') || 0;
        const stock = parseFloat(opt.dataset.stock || '0') || 0;
        const unit = opt.dataset.unit || 'u';
        const qty = Math.max(0, parseFloat(qtyInput?.value || '0') || 0);
        const overridePrice = priceInput?.value !== '' ? parseFloat(priceInput.value) : basePrice;
        const unitPrice = Number.isNaN(overridePrice) ? basePrice : Math.max(0, overridePrice);

        if (outTotal) outTotal.textContent = `S/ ${(qty * unitPrice).toFixed(2)}`;
        if (outStock) outStock.textContent = `${stock.toFixed(0)} ${unit}`;
        if (outWarning) {
            const exceeds = qty > stock && qty > 0;
            outWarning.classList.toggle('hidden', !exceeds);
        }
    };

    [productSelect, qtyInput, priceInput].forEach((el) => {
        el?.addEventListener('input', updateSaleCalc);
        el?.addEventListener('change', updateSaleCalc);
    });
    updateSaleCalc();
}

/* --------------------------------------------------------------------------
 * 11. Password Toggle & Strength Indicator
 * -------------------------------------------------------------------------- */
document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const wrapper = btn.closest('[data-password-field]');
        const input = wrapper?.querySelector('input');
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.querySelector('[data-eye-open]')?.classList.toggle('hidden', show);
        btn.querySelector('[data-eye-closed]')?.classList.toggle('hidden', !show);
    });
});

document.querySelectorAll('[data-password-strength]').forEach((input) => {
    const meter = document.getElementById(input.dataset.passwordStrength);
    if (!meter) return;
    const bar = meter.querySelector('[data-strength-bar]');
    const label = meter.querySelector('[data-strength-label]');

    const evaluate = () => {
        const val = input.value || '';
        const hasLen = val.length >= 12;
        const hasMixed = /[a-z]/.test(val) && /[A-Z]/.test(val);
        const hasNum = /\d/.test(val);
        const hasSym = /[^A-Za-z0-9]/.test(val);

        let score = 0;
        if (hasLen) score++;
        if (hasMixed) score++;
        if (hasNum) score++;
        if (hasSym) score++;

        const widths = ['0%', '28%', '55%', '82%', '100%'];
        const colors = ['bg-zinc-700', 'bg-rose-500', 'bg-amber-400', 'bg-cyan-400', 'bg-emerald-400'];
        const texts = ['Mínimo 12 caracteres, mayúsculas, minúsculas y números', 'Falta completar requisitos', 'Casi lista', 'Segura', 'Muy segura'];

        if (bar) {
            bar.className = `h-full rounded-full transition-all duration-300 ${colors[val ? score : 0]}`;
            bar.style.width = val ? widths[Math.max(1, score)] : '0%';
        }
        if (label) {
            label.textContent = val ? texts[Math.max(1, score)] : texts[0];
        }

        const toggleRule = (attr, ok) => {
            const el = meter.querySelector(`[${attr}]`);
            if (!el) return;
            el.classList.toggle('text-emerald-300', ok);
            el.classList.toggle('border-emerald-400/30', ok);
            el.classList.toggle('bg-emerald-400/10', ok);
            el.classList.toggle('text-zinc-500', !ok);
            el.classList.toggle('border-white/10', !ok);
            el.classList.toggle('bg-white/[.02]', !ok);
        };
        toggleRule('data-rule-len', hasLen);
        toggleRule('data-rule-mixed', hasMixed);
        toggleRule('data-rule-num', hasNum);
    };

    input.addEventListener('input', evaluate);
});

/* --------------------------------------------------------------------------
 * 12. Custom Cinematic Confirm Modal (Replaces native window.confirm)
 * -------------------------------------------------------------------------- */
const confirmModal = document.getElementById('cinema-confirm-modal');
if (confirmModal) {
    const modalTitle = confirmModal.querySelector('[data-confirm-title]');
    const modalBody = confirmModal.querySelector('[data-confirm-body]');
    const confirmBtn = confirmModal.querySelector('[data-confirm-accept]');
    const cancelBtns = confirmModal.querySelectorAll('[data-confirm-cancel]');
    let pendingForm = null;

    const closeModal = () => {
        confirmModal.classList.add('hidden');
        confirmModal.classList.remove('flex');
        pendingForm = null;
    };

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === 'true') return;
            e.preventDefault();
            pendingForm = form;
            if (modalTitle) modalTitle.textContent = form.dataset.confirmTitle || 'Confirmar acción';
            if (modalBody) modalBody.textContent = form.dataset.confirm || '¿Deseas continuar con esta acción?';
            confirmModal.classList.remove('hidden');
            confirmModal.classList.add('flex');
            confirmBtn?.focus();
        });
    });

    confirmBtn?.addEventListener('click', () => {
        if (!pendingForm) return;
        pendingForm.dataset.confirmed = 'true';
        pendingForm.submit();
        closeModal();
    });

    cancelBtns.forEach((btn) => btn.addEventListener('click', closeModal));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !confirmModal.classList.contains('hidden')) closeModal();
    });
}

/* --------------------------------------------------------------------------
 * 13. Mobile Navigation Drawer & Dismissible Toasts
 * -------------------------------------------------------------------------- */
const mobileDrawer = document.querySelector('[data-mobile-drawer]');
document.querySelectorAll('[data-drawer-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
        mobileDrawer?.classList.remove('hidden');
        mobileDrawer?.classList.add('flex');
    });
});
document.querySelectorAll('[data-drawer-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
        mobileDrawer?.classList.add('hidden');
        mobileDrawer?.classList.remove('flex');
    });
});

document.querySelectorAll('[data-toast]').forEach((toast) => {
    const close = () => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-8px)';
        setTimeout(() => toast.remove(), 320);
    };
    toast.querySelector('[data-toast-close]')?.addEventListener('click', close);
    setTimeout(close, 5600);
});

/* --------------------------------------------------------------------------
 * 14. Dynamic Site Editor & Real-Time Storefront Preview
 * -------------------------------------------------------------------------- */
const siteEditor = document.querySelector('[data-site-editor]');
if (siteEditor) {
    const form = document.getElementById('site-editor-form');
    const defaults = (() => {
        try {
            return JSON.parse(siteEditor.dataset.defaults || '{}');
        } catch {
            return {};
        }
    })();

    const tabButtons = Array.from(siteEditor.querySelectorAll('[data-section-tab]'));
    const sectionCards = Array.from(siteEditor.querySelectorAll('[data-section-card]'));
    const dirtyBadge = siteEditor.querySelector('[data-editor-dirty-badge]');
    const dirtyDot = siteEditor.querySelector('[data-dirty-dot]');
    const dirtyText = siteEditor.querySelector('[data-dirty-text]');
    const activeCountNode = document.querySelector('[data-preview-active-count]');
    const waTopBadge = document.querySelector('[data-preview-wa-badge]');
    const waTestLink = siteEditor.querySelector('[data-wa-test-link]');
    const waHelper = siteEditor.querySelector('[data-wa-helper]');
    const previewStage = siteEditor.querySelector('[data-preview-stage]');
    const previewShell = siteEditor.querySelector('[data-preview-frame-shell]');
    const previewFrame = siteEditor.querySelector('[data-site-preview-frame]');
    const previewReloadBtn = siteEditor.querySelector('[data-preview-reload]');

    let isDirty = false;
    let isSubmitting = false;
    let previewMode = 'desktop';

    const markDirty = (dirty) => {
        isDirty = dirty;
        if (!dirtyBadge || !dirtyDot || !dirtyText) return;
        dirtyText.textContent = dirty ? 'Cambios sin guardar' : 'Sincronizado';
        dirtyDot.classList.toggle('bg-amber-400', dirty);
        dirtyDot.classList.toggle('bg-emerald-400', !dirty);
        dirtyBadge.classList.toggle('border-amber-400/35', dirty);
        dirtyBadge.classList.toggle('text-amber-200', dirty);
        dirtyBadge.classList.toggle('border-white/10', !dirty);
        dirtyBadge.classList.toggle('text-zinc-400', !dirty);
    };

    const getField = (section, role) =>
        siteEditor.querySelector(`[data-section-input="${section}"][data-field-role="${role}"]`);

    const getSectionState = (section) => {
        const activeEl = getField(section, 'active');
        const eyebrowEl = getField(section, 'eyebrow');
        const titleEl = getField(section, 'title');
        const subtitleEl = getField(section, 'subtitle');
        const contentEl = getField(section, 'content');
        const ctaLabelEl = getField(section, 'cta_label');
        const ctaUrlEl = getField(section, 'cta_url');
        const secCtaLabelEl = getField(section, 'secondary_cta_label');
        const secCtaUrlEl = getField(section, 'secondary_cta_url');
        const waEl = getField(section, 'whatsapp');

        return {
            active: activeEl ? activeEl.checked : true,
            eyebrow: eyebrowEl ? eyebrowEl.value.trim() : '',
            title: titleEl ? titleEl.value.trim() : '',
            subtitle: subtitleEl ? subtitleEl.value.trim() : '',
            content: contentEl ? contentEl.value : '',
            ctaLabel: ctaLabelEl ? ctaLabelEl.value.trim() : '',
            ctaUrl: ctaUrlEl ? ctaUrlEl.value.trim() : '',
            secondaryCtaLabel: secCtaLabelEl ? secCtaLabelEl.value.trim() : '',
            secondaryCtaUrl: secCtaUrlEl ? secCtaUrlEl.value.trim() : '',
            whatsapp: waEl ? waEl.value.replace(/\D+/g, '') : '',
        };
    };

    const isDestinationValid = (raw) => {
        const val = String(raw || '').trim();
        if (!val) return true;
        if (/^#[A-Za-z][\w-]*$/.test(val) || /^\/(?!\/)[^\s]*$/.test(val)) return true;
        return /^https?:\/\/[^\s/$.?#].[^\s]*$/i.test(val);
    };

    const validateUrlInputs = () => {
        siteEditor.querySelectorAll('[data-url-validate]').forEach((input) => {
            const ok = isDestinationValid(input.value);
            const hint = input.parentElement?.querySelector('[data-url-hint]');
            input.classList.toggle('border-amber-400/60', !ok);
            hint?.classList.toggle('hidden', ok);
        });
    };

    const parseFaqLines = (raw) =>
        String(raw || '')
            .split(/\r\n|\r|\n/)
            .map((line) => line.trim())
            .filter(Boolean)
            .map((line) => {
                const match = line.match(/^((?:¿)?[^?]+\?)\s*(.+)$/);
                if (match) {
                    return { q: match[1].trim(), a: match[2].trim() };
                }
                return { q: line.endsWith('?') ? line : `${line}?`, a: '' };
            });

    const serializeFaqPairs = (pairs) =>
        pairs
            .map(({ q, a }) => {
                const cleanQ = q.replace(/[\r\n]+/g, ' ').trim();
                const cleanA = a.replace(/[\r\n]+/g, ' ').trim();
                if (!cleanQ && !cleanA) return '';
                const formattedQ = cleanQ.endsWith('?') ? cleanQ : `${cleanQ}?`;
                return cleanA ? `${formattedQ} ${cleanA}` : formattedQ;
            })
            .filter(Boolean)
            .join('\n');

    const updateCharCounters = () => {
        siteEditor.querySelectorAll('[data-char-target]').forEach((input) => {
            const counter = siteEditor.querySelector(`[data-char-count="${input.dataset.charTarget}"]`);
            if (!counter) return;
            const max = input.getAttribute('maxlength') || '';
            counter.textContent = max ? `${input.value.length}/${max}` : String(input.value.length);
        });
    };

    const layoutPreviewFrame = () => {
        if (!previewStage || !previewShell || !previewFrame) return;

        const isMobile = previewMode === 'mobile';
        const availH = Math.max(420, previewShell.clientHeight);

        if (isMobile) {
            previewShell.style.maxWidth = '390px';
            previewFrame.style.width = '100%';
            previewFrame.style.height = `${availH}px`;
            previewFrame.style.transform = 'none';
            previewFrame.style.transformOrigin = 'top left';
            return;
        }

        previewShell.style.maxWidth = '100%';
        const availW = Math.max(280, previewShell.clientWidth);
        const desktopW = 1180;
        const scale = Math.min(1, availW / desktopW);
        previewFrame.style.width = `${desktopW}px`;
        previewFrame.style.height = `${Math.ceil(availH / scale)}px`;
        previewFrame.style.transform = `scale(${scale})`;
        previewFrame.style.transformOrigin = 'top left';
    };

    const postToPreview = (payload) => {
        if (!previewFrame?.contentWindow) return;
        try {
            previewFrame.contentWindow.postMessage(payload, window.location.origin);
        } catch {
            // Ignore transient reload states
        }
    };

    const syncPreview = () => {
        const home = getSectionState('home');
        const banner = getSectionState('banner');
        const about = getSectionState('about');
        const faq = getSectionState('faq');
        const contact = getSectionState('contact');

        const activeTotal = [home, banner, about, faq, contact].filter((s) => s.active).length;
        if (activeCountNode) activeCountNode.textContent = String(activeTotal);

        ['home', 'banner', 'about', 'faq', 'contact'].forEach((key) => {
            const state = { home, banner, about, faq, contact }[key];
            const label = siteEditor.querySelector(`[data-visibility-label="${key}"]`);
            if (label) {
                label.textContent = state.active ? 'Visible en el sitio' : 'Oculto';
                label.classList.toggle('text-emerald-300', state.active);
                label.classList.toggle('text-zinc-400', !state.active);
            }
        });

        const localWaDigits = contact.whatsapp.startsWith('51') ? contact.whatsapp.slice(2) : contact.whatsapp;
        const waValid = /^519\d{8}$/.test(contact.whatsapp);
        if (waTopBadge) {
            waTopBadge.textContent = waValid ? `+${contact.whatsapp}` : 'Sin configurar';
            waTopBadge.classList.toggle('text-emerald-300', waValid);
            waTopBadge.classList.toggle('text-amber-300', !waValid);
        }
        if (waTestLink) {
            waTestLink.href = waValid ? `https://wa.me/${contact.whatsapp}` : '#';
            waTestLink.classList.toggle('pointer-events-none', !waValid);
            waTestLink.classList.toggle('opacity-40', !waValid);
        }
        if (waHelper && getField('contact', 'whatsapp')) {
            if (localWaDigits.length > 0 && !waValid) {
                waHelper.textContent = 'Ingresa un celular peruano de 9 dígitos después de +51 (ej. +51987654321).';
                waHelper.classList.add('text-amber-300');
                waHelper.classList.remove('text-zinc-400');
            } else if (waValid) {
                waHelper.textContent = `Listo: se guardará como ${contact.whatsapp} (enlace directo wa.me/${contact.whatsapp}).`;
                waHelper.classList.remove('text-amber-300');
                waHelper.classList.add('text-zinc-400');
            } else {
                waHelper.textContent = 'Si queda solo +51, el formulario solo registra la consulta en Consultas web sin abrir WhatsApp.';
                waHelper.classList.remove('text-amber-300');
                waHelper.classList.add('text-zinc-400');
            }
        }

        validateUrlInputs();

        postToPreview({
            type: 'nexo-site-preview-sync',
            sections: { home, banner, about, faq, contact },
        });
    };

    // Structured FAQ Builder synchronized 1:1 with sections[faq][content]
    const faqTextarea = getField('faq', 'content');
    const faqBuilder = siteEditor.querySelector('[data-faq-builder]');
    const faqAddBtn = siteEditor.querySelector('[data-faq-add]');
    const faqToggleRawBtn = siteEditor.querySelector('[data-faq-toggle-raw]');
    const faqRawWrap = siteEditor.querySelector('[data-faq-raw-wrap]');

    let faqPairs = faqTextarea ? parseFaqLines(faqTextarea.value) : [];
    if (!faqPairs.length && faqBuilder) {
        faqPairs = [{ q: '¿Cuál es su horario?', a: 'Atendemos todos los días.' }];
    }

    const syncFaqTextareaFromBuilder = () => {
        if (!faqTextarea) return;
        faqTextarea.value = serializeFaqPairs(faqPairs);
        syncPreview();
    };

    const renderFaqBuilder = () => {
        if (!faqBuilder) return;
        faqBuilder.replaceChildren();

        if (!faqPairs.length) {
            const empty = document.createElement('div');
            empty.className = 'rounded-2xl border border-dashed border-white/15 bg-white/[.02] px-4 py-4 text-center text-xs text-zinc-400';
            empty.textContent = 'No hay preguntas agregadas. Usa «Agregar pregunta» para crear el acordeón.';
            faqBuilder.appendChild(empty);
            return;
        }

        faqPairs.forEach((pair, idx) => {
            const card = document.createElement('div');
            card.className = 'rounded-2xl border border-white/10 bg-white/[.025] p-3.5 space-y-2.5';

            const top = document.createElement('div');
            top.className = 'flex items-center justify-between gap-2';

            const num = document.createElement('span');
            num.className = 'font-mono-num text-[10px] font-bold uppercase tracking-wider text-emerald-300';
            num.textContent = `Pregunta ${String(idx + 1).padStart(2, '0')}`;
            top.appendChild(num);

            const actions = document.createElement('div');
            actions.className = 'flex items-center gap-1';

            const mkBtn = (label, disabled, title, handler) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'rounded-lg border border-white/10 bg-white/[.03] px-2 py-0.5 text-[10px] font-bold text-zinc-300 transition hover:border-white/25 hover:text-white disabled:opacity-30';
                b.textContent = label;
                b.title = title;
                b.disabled = disabled;
                b.addEventListener('click', handler);
                return b;
            };

            actions.appendChild(mkBtn('↑', idx === 0, 'Subir pregunta', () => {
                [faqPairs[idx - 1], faqPairs[idx]] = [faqPairs[idx], faqPairs[idx - 1]];
                renderFaqBuilder();
                syncFaqTextareaFromBuilder();
                markDirty(true);
            }));

            actions.appendChild(mkBtn('↓', idx === faqPairs.length - 1, 'Bajar pregunta', () => {
                [faqPairs[idx + 1], faqPairs[idx]] = [faqPairs[idx], faqPairs[idx + 1]];
                renderFaqBuilder();
                syncFaqTextareaFromBuilder();
                markDirty(true);
            }));

            actions.appendChild(mkBtn('Quitar', false, 'Eliminar pregunta', () => {
                faqPairs.splice(idx, 1);
                renderFaqBuilder();
                syncFaqTextareaFromBuilder();
                markDirty(true);
            }));

            top.appendChild(actions);
            card.appendChild(top);

            const qInput = document.createElement('input');
            qInput.type = 'text';
            qInput.className = 'field text-xs';
            qInput.placeholder = 'Ej. ¿Hacen entregas en el barrio?';
            qInput.value = pair.q;
            qInput.addEventListener('input', () => {
                faqPairs[idx].q = qInput.value;
                syncFaqTextareaFromBuilder();
                markDirty(true);
            });
            card.appendChild(qInput);

            const aInput = document.createElement('input');
            aInput.type = 'text';
            aInput.className = 'field text-xs';
            aInput.placeholder = 'Respuesta clara y breve…';
            aInput.value = pair.a;
            aInput.addEventListener('input', () => {
                faqPairs[idx].a = aInput.value;
                syncFaqTextareaFromBuilder();
                markDirty(true);
            });
            card.appendChild(aInput);

            faqBuilder.appendChild(card);
        });
    };

    if (faqBuilder) {
        renderFaqBuilder();
    }

    faqAddBtn?.addEventListener('click', () => {
        faqPairs.push({ q: '¿Nueva consulta?', a: '' });
        renderFaqBuilder();
        syncFaqTextareaFromBuilder();
        markDirty(true);
        const inputs = faqBuilder?.querySelectorAll('input');
        inputs?.[inputs.length - 2]?.focus();
    });

    faqToggleRawBtn?.addEventListener('click', () => {
        if (!faqRawWrap || !faqBuilder) return;
        const showRaw = faqRawWrap.classList.contains('hidden');
        if (!showRaw && faqTextarea) {
            faqPairs = parseFaqLines(faqTextarea.value);
            renderFaqBuilder();
        }
        faqRawWrap.classList.toggle('hidden', !showRaw);
        faqBuilder.classList.toggle('hidden', showRaw);
        faqToggleRawBtn.textContent = showRaw ? 'Modo visual' : 'Modo texto';
    });

    faqTextarea?.addEventListener('input', () => {
        faqPairs = parseFaqLines(faqTextarea.value);
        markDirty(true);
        syncPreview();
    });

    // Section tabs filtering
    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.sectionTab;
            tabButtons.forEach((b) => {
                const active = b === btn;
                b.setAttribute('aria-selected', active ? 'true' : 'false');
                b.classList.toggle('border-emerald-400/40', active);
                b.classList.toggle('bg-emerald-500/20', active);
                b.classList.toggle('text-emerald-200', active);
                b.classList.toggle('border-white/10', !active);
                b.classList.toggle('bg-white/3', !active);
                b.classList.toggle('text-zinc-400', !active);
            });

            sectionCards.forEach((card) => {
                const match = target === 'all' || card.dataset.sectionCard === target;
                card.classList.toggle('hidden', !match);
            });
        });
    });

    // Quick CTA destination presets
    siteEditor.querySelectorAll('[data-cta-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.ctaTarget;
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            input.value = btn.dataset.ctaPreset || '#productos';
            markDirty(true);
            syncPreview();
        });
    });

    // Reset section to suggested defaults
    siteEditor.querySelectorAll('[data-reset-section]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.resetSection;
            const d = defaults[key];
            if (!d) return;

            const eyebrowEl = getField(key, 'eyebrow');
            const titleEl = getField(key, 'title');
            const subtitleEl = getField(key, 'subtitle');
            const contentEl = getField(key, 'content');
            const ctaLabelEl = getField(key, 'cta_label');
            const ctaUrlEl = getField(key, 'cta_url');
            const secCtaLabelEl = getField(key, 'secondary_cta_label');
            const secCtaUrlEl = getField(key, 'secondary_cta_url');
            const activeEl = getField(key, 'active');

            if (eyebrowEl) eyebrowEl.value = d.eyebrow ?? '';
            if (titleEl) titleEl.value = d.title ?? '';
            if (subtitleEl) subtitleEl.value = d.subtitle ?? '';
            if (contentEl) contentEl.value = d.content ?? '';
            if (ctaLabelEl) ctaLabelEl.value = d.cta_label ?? '';
            if (ctaUrlEl) ctaUrlEl.value = d.cta_url ?? '';
            if (secCtaLabelEl) secCtaLabelEl.value = d.secondary_cta_label ?? '';
            if (secCtaUrlEl) secCtaUrlEl.value = d.secondary_cta_url ?? '';
            if (activeEl) activeEl.checked = true;

            if (key === 'faq' && contentEl) {
                faqPairs = parseFaqLines(contentEl.value);
                renderFaqBuilder();
            }

            markDirty(true);
            updateCharCounters();
            syncPreview();
        });
    });

    // Listen to all editor inputs for instant preview sync
    siteEditor.querySelectorAll('[data-section-input]').forEach((input) => {
        const evt = input.type === 'checkbox' ? 'change' : 'input';
        input.addEventListener(evt, () => {
            markDirty(true);
            updateCharCounters();
            syncPreview();
        });
    });

    // Preview Desktop vs Mobile switcher
    const modeButtons = siteEditor.querySelectorAll('[data-preview-mode]');
    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            previewMode = btn.dataset.previewMode === 'mobile' ? 'mobile' : 'desktop';
            modeButtons.forEach((b) => {
                const active = b === btn;
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
                b.classList.toggle('bg-emerald-500/20', active);
                b.classList.toggle('text-emerald-200', active);
                b.classList.toggle('text-zinc-400', !active);
            });
            layoutPreviewFrame();
        });
    });

    previewReloadBtn?.addEventListener('click', () => {
        if (!previewFrame) return;
        previewFrame.contentWindow?.location.reload();
    });

    previewFrame?.addEventListener('load', () => {
        layoutPreviewFrame();
        syncPreview();
    });

    window.addEventListener('message', (event) => {
        if (event.origin === window.location.origin && event.data?.type === 'nexo-site-preview-ready') {
            layoutPreviewFrame();
            syncPreview();
        }
    });

    if (typeof ResizeObserver !== 'undefined' && previewStage) {
        new ResizeObserver(() => layoutPreviewFrame()).observe(previewStage);
    }
    window.addEventListener('resize', layoutPreviewFrame, { passive: true });

    // Preview jump buttons
    siteEditor.querySelectorAll('[data-preview-scroll]').forEach((btn) => {
        btn.addEventListener('click', () => {
            postToPreview({
                type: 'nexo-site-preview-scroll',
                anchor: btn.dataset.previewScroll,
            });
        });
    });

    form?.addEventListener('submit', () => {
        isSubmitting = true;
    });

    window.addEventListener('beforeunload', (e) => {
        if (isDirty && !isSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    layoutPreviewFrame();
    updateCharCounters();
    validateUrlInputs();
    syncPreview();
}

/* --------------------------------------------------------------------------
 * 15. Admin Users & RBAC Matrix Helpers
 * -------------------------------------------------------------------------- */
const roleSelect = document.querySelector('[data-user-role-select]');
const rolePreview = document.querySelector('[data-role-preview]');

if (roleSelect && rolePreview) {
    const badgeEl = rolePreview.querySelector('[data-role-preview-badge]');
    const titleEl = rolePreview.querySelector('[data-role-preview-title]');
    const descEl = rolePreview.querySelector('[data-role-preview-desc]');
    const countEl = rolePreview.querySelector('[data-role-preview-count]');
    const listEl = rolePreview.querySelector('[data-role-preview-perms]');

    const renderRolePreview = () => {
        const option = roleSelect.selectedOptions[0];
        if (!option) return;

        let meta = null;
        try {
            meta = JSON.parse(option.dataset.roleMeta || 'null');
        } catch {
            meta = null;
        }
        if (!meta) return;

        if (titleEl) titleEl.textContent = meta.name || 'Rol seleccionado';
        if (descEl) descEl.textContent = meta.description || 'Sin descripción registrada.';
        if (badgeEl) {
            badgeEl.textContent = meta.is_super_admin ? 'Acceso total' : 'RBAC granular';
            badgeEl.className = `inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider ${meta.badge_class || 'border-fuchsia-400/25 bg-fuchsia-500/12 text-fuchsia-300'}`;
        }

        const perms = Array.isArray(meta.permissions) ? meta.permissions : [];
        if (countEl) {
            countEl.textContent = meta.is_super_admin
                ? 'Todos los módulos'
                : `${perms.length} ${perms.length === 1 ? 'permiso activo' : 'permisos activos'}`;
        }

        if (listEl) {
            listEl.innerHTML = '';
            if (meta.is_super_admin) {
                const pill = document.createElement('span');
                pill.className = 'inline-flex items-center gap-1.5 rounded-xl border border-fuchsia-400/25 bg-fuchsia-500/10 px-2.5 py-1 text-[11px] font-bold text-fuchsia-200';
                pill.textContent = 'Control absoluto del sistema, usuarios y roles';
                listEl.appendChild(pill);
            } else if (!perms.length) {
                const empty = document.createElement('span');
                empty.className = 'text-[11px] text-zinc-500';
                empty.textContent = 'Este rol aún no tiene permisos marcados.';
                listEl.appendChild(empty);
            } else {
                perms.forEach((p) => {
                    const chip = document.createElement('span');
                    chip.className = 'inline-flex items-center rounded-lg border border-white/10 bg-white/[.04] px-2 py-1 text-[11px] font-semibold text-zinc-200';
                    chip.textContent = p;
                    listEl.appendChild(chip);
                });
            }
        }
    };

    roleSelect.addEventListener('change', renderRolePreview);
    renderRolePreview();
}

const roleMatrixForm = document.querySelector('[data-role-matrix-form]');
if (roleMatrixForm) {
    const nameInput = roleMatrixForm.querySelector('[data-role-name-input]');
    const slugInput = roleMatrixForm.querySelector('[data-role-slug-input]');
    const selectedCountEl = roleMatrixForm.querySelector('[data-perm-selected-count]');
    const moduleCards = Array.from(roleMatrixForm.querySelectorAll('[data-perm-module-card]'));
    const allCheckboxes = Array.from(roleMatrixForm.querySelectorAll('[data-perm-checkbox]'));

    const slugify = (val) => val
        .toString()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80);

    if (nameInput && slugInput && !slugInput.readOnly && !slugInput.disabled) {
        if (slugInput.value.trim() !== '') {
            slugInput.dataset.touched = 'true';
        }
        slugInput.addEventListener('input', () => {
            slugInput.dataset.touched = slugInput.value.trim() !== '' ? 'true' : '';
        });
        nameInput.addEventListener('input', () => {
            if (!slugInput.dataset.touched) {
                slugInput.value = slugify(nameInput.value);
            }
        });
    }

    const syncMatrixCounts = () => {
        const checkedTotal = allCheckboxes.filter((cb) => cb.checked).length;
        if (selectedCountEl) {
            selectedCountEl.textContent = String(checkedTotal);
        }

        moduleCards.forEach((card) => {
            const cbs = Array.from(card.querySelectorAll('[data-perm-checkbox]'));
            const checkedCount = cbs.filter((cb) => cb.checked).length;
            const modToggle = card.querySelector('[data-module-toggle]');
            const modCounter = card.querySelector('[data-module-counter]');

            if (modCounter) {
                modCounter.textContent = `${checkedCount}/${cbs.length}`;
            }
            if (modToggle) {
                modToggle.checked = cbs.length > 0 && checkedCount === cbs.length;
                modToggle.indeterminate = checkedCount > 0 && checkedCount < cbs.length;
            }
        });
    };

    allCheckboxes.forEach((cb) => cb.addEventListener('change', syncMatrixCounts));

    roleMatrixForm.querySelectorAll('[data-module-toggle]').forEach((modToggle) => {
        modToggle.addEventListener('change', () => {
            const card = modToggle.closest('[data-perm-module-card]');
            if (!card) return;
            card.querySelectorAll('[data-perm-checkbox]:not(:disabled)').forEach((cb) => {
                cb.checked = modToggle.checked;
            });
            syncMatrixCounts();
        });
    });

    roleMatrixForm.querySelector('[data-perm-select-all]')?.addEventListener('click', () => {
        allCheckboxes.forEach((cb) => {
            if (!cb.disabled) cb.checked = true;
        });
        syncMatrixCounts();
    });

    roleMatrixForm.querySelector('[data-perm-select-none]')?.addEventListener('click', () => {
        allCheckboxes.forEach((cb) => {
            if (!cb.disabled) cb.checked = false;
        });
        syncMatrixCounts();
    });

    syncMatrixCounts();
}

/* --------------------------------------------------------------------------
 * 16. Peruvian Phone (+51) Lock & Strict Numeric Anti-Letters Guard
 * -------------------------------------------------------------------------- */
const normalizePeruPhoneInput = (rawValue) => {
    const digits = String(rawValue || '').replace(/\D+/g, '');
    const local = digits.startsWith('51') ? digits.slice(2, 11) : digits.slice(0, 9);

    return `+51${local}`;
};

document.querySelectorAll('[data-peru-phone]').forEach((input) => {
    const PREFIX = '+51';
    const isOptional = input.dataset.peruPhone === 'optional';
    const form = input.closest('form');

    input.value = normalizePeruPhoneInput(input.value);

    const clampCaret = () => {
        requestAnimationFrame(() => {
            if (document.activeElement !== input) return;
            if (input.selectionStart !== null && input.selectionStart < PREFIX.length) {
                const end = Math.max(PREFIX.length, input.selectionEnd ?? PREFIX.length);
                input.setSelectionRange(PREFIX.length, end);
            }
        });
    };

    input.addEventListener('focus', clampCaret);
    input.addEventListener('click', clampCaret);

    input.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) return;

        const navKeys = ['Tab', 'Enter', 'Escape', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
        if (navKeys.includes(e.key)) {
            if (e.key === 'Home') {
                e.preventDefault();
                input.setSelectionRange(PREFIX.length, PREFIX.length);
            }
            return;
        }

        const start = input.selectionStart ?? PREFIX.length;
        const end = input.selectionEnd ?? PREFIX.length;

        if (e.key === 'Backspace') {
            if (start <= PREFIX.length && end <= PREFIX.length) {
                e.preventDefault();
            } else if (start < PREFIX.length && end > PREFIX.length) {
                e.preventDefault();
                input.value = PREFIX + input.value.slice(end);
                input.setSelectionRange(PREFIX.length, PREFIX.length);
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
            return;
        }

        if (e.key === 'Delete') {
            if (start < PREFIX.length) {
                e.preventDefault();
            }
            return;
        }

        if (e.key.length === 1) {
            if (!/^\d$/.test(e.key)) {
                e.preventDefault();
                return;
            }
            const selectionLen = Math.max(0, end - start);
            if (input.value.length - selectionLen >= 12) {
                e.preventDefault();
            }
        }
    });

    input.addEventListener('paste', (e) => {
        const text = e.clipboardData?.getData('text') || '';
        const pastedDigits = text.replace(/\D+/g, '');
        e.preventDefault();
        if (!pastedDigits) return;

        const currentLocal = input.value.slice(PREFIX.length);
        let nextValue;

        if (pastedDigits.length >= 11 && pastedDigits.startsWith('51')) {
            nextValue = normalizePeruPhoneInput(pastedDigits);
        } else if (pastedDigits.length === 9 && pastedDigits.startsWith('9') && currentLocal === '') {
            nextValue = `${PREFIX}${pastedDigits}`;
        } else {
            const start = Math.max(PREFIX.length, input.selectionStart ?? input.value.length);
            const end = Math.max(start, input.selectionEnd ?? start);
            const merged = input.value.slice(0, start) + pastedDigits + input.value.slice(end);
            nextValue = normalizePeruPhoneInput(merged);
        }

        input.value = nextValue;
        input.setSelectionRange(nextValue.length, nextValue.length);
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    input.addEventListener('input', () => {
        const normalized = normalizePeruPhoneInput(input.value);
        if (input.value !== normalized) {
            input.value = normalized;
            if (document.activeElement === input) {
                input.setSelectionRange(normalized.length, normalized.length);
            }
        }
    });

    if (form && isOptional) {
        form.addEventListener('submit', () => {
            if (input.value.trim() === PREFIX) {
                input.value = '';
            }
        });
    }
});

document.querySelectorAll('[data-numeric-only]').forEach((input) => {
    input.addEventListener('keydown', (e) => {
        if (input.dataset.numericOnly !== 'true') return;
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (e.key.length === 1 && !/^\d$/.test(e.key)) {
            e.preventDefault();
        }
    });
});

document.querySelectorAll('[data-person-name]').forEach((input) => {
    const allowedChar = /^[\p{L}\s.'-]$/u;

    const sanitizePersonName = (val) =>
        String(val || '')
            .replace(/[^\p{L}\s.'-]/gu, '')
            .replace(/--+/g, '-')
            .replace(/^[^\p{L}]+/u, '');

    input.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        if (e.key.length !== 1) return;

        if (!allowedChar.test(e.key)) {
            e.preventDefault();
            return;
        }

        const start = input.selectionStart ?? input.value.length;
        if (start === 0 && !/^\p{L}$/u.test(e.key)) {
            e.preventDefault();
            return;
        }
        if (e.key === '-' && start > 0 && input.value[start - 1] === '-') {
            e.preventDefault();
        }
    });

    input.addEventListener('input', () => {
        const cleaned = sanitizePersonName(input.value);
        if (input.value !== cleaned) {
            input.value = cleaned;
        }
    });
});

/* --------------------------------------------------------------------------
 * 17. Ribbon Type 3D Satin Band (Lazy-loaded above Footer)
 * -------------------------------------------------------------------------- */
document.querySelectorAll('[data-ribbon-type]').forEach((ribbonStage) => {
    const bootRibbon = () => {
        import('./ribbon-type')
            .then(({ initRibbonType }) => {
                initRibbonType(ribbonStage, { prefersReducedMotion });
            })
            .catch(() => {
                ribbonStage.querySelector('[data-ribbon-fallback]')?.classList.remove('hidden');
            });
    };

    if ('IntersectionObserver' in window) {
        const rect = ribbonStage.getBoundingClientRect();
        if (rect.top <= window.innerHeight + 480) {
            bootRibbon();
        } else {
            const lazyObserver = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        lazyObserver.disconnect();
                        bootRibbon();
                    }
                });
            }, { rootMargin: '480px 0px' });
            lazyObserver.observe(ribbonStage);
        }
    } else {
        bootRibbon();
    }
});

/* --------------------------------------------------------------------------
 * 18. Matrix Infinite Carousel Banner (Section 01 · Sobre nosotros)
 * -------------------------------------------------------------------------- */
document.querySelectorAll('[data-matrix-carousel]').forEach((carouselRoot) => {
    const bootCarousel = () => {
        import('./matrix-carousel').then(({ initMatrixCarousel }) => {
            initMatrixCarousel(carouselRoot, { prefersReducedMotion });
        });
    };

    if ('IntersectionObserver' in window) {
        const rect = carouselRoot.getBoundingClientRect();
        if (rect.top <= window.innerHeight + 360) {
            bootCarousel();
        } else {
            const io = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        io.disconnect();
                        bootCarousel();
                    }
                });
            }, { rootMargin: '360px 0px' });
            io.observe(carouselRoot);
        }
    } else {
        bootCarousel();
    }
});

/* --------------------------------------------------------------------------
 * 19. Admin Panel Light / Dark Theme Switcher (Sun & Moon Toggle)
 * -------------------------------------------------------------------------- */
const adminThemeToggles = Array.from(document.querySelectorAll('[data-admin-theme-toggle]'));
if (adminThemeToggles.length) {
    const ADMIN_THEME_KEY = 'nexo_admin_theme';

    const readAdminTheme = () => {
        try {
            return localStorage.getItem(ADMIN_THEME_KEY) === 'dark' ? 'dark' : 'light';
        } catch {
            return 'light';
        }
    };

    const applyAdminTheme = (theme, persist = true) => {
        const isDark = theme === 'dark';
        document.documentElement.dataset.adminTheme = isDark ? 'dark' : 'light';
        document.documentElement.classList.toggle('admin-theme-dark', isDark);

        adminThemeToggles.forEach((toggle) => {
            toggle.setAttribute('aria-checked', isDark ? 'true' : 'false');
            toggle.setAttribute(
                'title',
                isDark ? 'Cambiar a modo claro (blanco)' : 'Cambiar a modo oscuro'
            );
        });

        if (persist) {
            try {
                localStorage.setItem(ADMIN_THEME_KEY, isDark ? 'dark' : 'light');
            } catch {
                // Ignore restricted storage contexts
            }
        }
    };

    applyAdminTheme(readAdminTheme(), false);

    adminThemeToggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const isCurrentlyDark = document.documentElement.classList.contains('admin-theme-dark');
            applyAdminTheme(isCurrentlyDark ? 'light' : 'dark', true);
        });
    });

    window.addEventListener('storage', (event) => {
        if (event.key === ADMIN_THEME_KEY) {
            applyAdminTheme(event.newValue === 'dark' ? 'dark' : 'light', false);
        }
    });
}

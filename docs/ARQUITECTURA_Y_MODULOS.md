# Arquitectura Técnica, Módulos y Guía Operativa

## 1. Mapa de Capas y Carpetas Clave

```text
├── app/
│   ├── Console/Commands/
│   │   ├── CheckOllamaCommand.php        # `php artisan ollama:check --warm`
│   │   └── ExportDatabaseSqlCommand.php  # `php artisan db:export-sql`
│   ├── Http/
│   │   ├── Controllers/                  # SiteController, ProductController, PosController, etc.
│   │   └── Middleware/                   # EnsurePermission, SanitizeAndGuardInputs, SecurityHeaders
│   ├── Models/                           # Product, Category, Client, Supplier, Sale, PosSale, SiteSection, Role, Permission, User
│   ├── Providers/AppServiceProvider.php  # Gate RBAC, View::composer badges e invalidación de caché
│   ├── Services/                         # PosAiService, PosLocalOrderParser, LocalSpeechService, StyledXlsxExporter
│   └── Support/InputGuard.php            # Normalización Perú (+51), anti-XSS, anti-SQLi, escapeLike
├── database/
│   ├── migrations/                       # 22 migraciones incrementales
│   ├── seeders/                          # DatabaseSeeder, CategorySeeder, DemoSeeder, BodegaCatalogSeeder, DemoUsersSeeder
│   └── sql/bodega_los_olivos_mysql.sql   # Snapshot real completo para Laragon/XAMPP
├── public/
│   ├── images/bodega-peru.jpg            # Lámina principal optimizada (1376x768)
│   ├── images/products/                  # Fotos reales de productos (ruta relativa en `products.image_path`)
│   └── models/bodega-3d.glb              # Escena 3D Blender para portada pública
├── resources/
│   ├── css/{app.css,pos.css}             # Tailwind CSS 4 + temas Claro/Oscuro y Flip Cards
│   ├── js/
│   │   ├── app.js                        # UI pública/admin, búsqueda/paginación catálogo, Flip Cards, editor live
│   │   ├── bodega-3d.js                  # Motor Three.js + GLTFLoader + Raycaster + fallback seguro
│   │   ├── ribbon-type.js                # Cinta 3D interactiva sobre el footer
│   │   ├── matrix-carousel.js            # Carrusel editorial de pilares
│   │   └── pos/                          # App React 19 + TypeScript del Punto de Venta
│   └── views/                            # Vistas Blade (`layouts/`, `site/`, `admin/`, `auth/`, `components/`)
└── scripts/
    ├── bootstrap-db.php                  # Crea BD e importa `.sql` automáticamente si está vacía
    ├── setup-isolated.ps1                # Instalador todo-en-uno Windows con PHP 8.3 portátil
    ├── start-isolated.ps1                # Migración + caché de rutas/eventos/vistas + `artisan serve`
    └── stt-windows.ps1                   # Respaldo STT local Windows SAPI para POS
```

---

## 2. Storefront Público (`/`)

Controlado por [`SiteController@home`](../app/Http/Controllers/SiteController.php) y [`resources/views/site/home.blade.php`](../resources/views/site/home.blade.php):

1. **Portada Editorial + Visor 3D (`bodega-3d.js`):**
   - Carga diferida del modelo `public/models/bodega-3d.glb` mediante `requestIdleCallback`, manteniendo instantáneamente visible `public/images/bodega-peru.jpg` con `<link rel="preload" fetchpriority="high">`.
   - Convierte materiales pesados a `MeshPhongMaterial`, fusiona geometría estática e instancia ítems repetidos.
   - **Scheduler determinista de renderizado:** solo 1 `requestAnimationFrame` activo cuando hay movimiento (`OrbitControls` o vuelo de cámara), **0 fps en reposo**, pausa automática al salir del viewport (`IntersectionObserver`) o cambiar de pestaña (`visibilitychange`), liberación GPU en `pagehide` y recuperación/fallback fotográfico automático ante `webglcontextlost`.
   - En la vista previa embebida del editor (`/?preview=1`) omite el montaje WebGL pesado para respuesta instantánea dentro del `<iframe>`.
2. **Catálogo vivo «Un vistazo a nuestra despensa»:**
   - **Paginación de 8 tarjetas por página** (`SiteController::HOME_CATALOG_PER_PAGE = 8`) + **buscador en tiempo real** sin tildes por nombre, categoría, unidad o SKU (`/?q=...&cat=...&page=...`), operado en cliente sobre un índice JSON compacto con respaldo SSR.
   - **Sincronización automática de categorías activas:** todas las categorías activas creadas en `/admin/categorias` aparecen inmediatamente en la vitrina; si aún no tienen stock disponible, muestran el aviso editorial *«Por el momento esta categoría está agotada»* con botón de consulta directa por WhatsApp.
   - **Tarjetas 3D Flip Card con foto y WhatsApp SKU:** sprites SVG `<symbol>`/`<use>`, carga de imágenes del reverso bajo demanda (`data-flip-src` al hover/focus/click) y enlace dinámico a WhatsApp (`https://wa.me/{whatsapp}?text=...`) con nombre, **SKU real de BD**, precio y unidad.
3. **Asistente comercial público (`PublicChatController`):** responde sobre productos públicos con stock, precios de venta (nunca costos internos), preguntas frecuentes y contacto.

---

## 3. Panel Administrativo (`/admin/*`)

1. **Tema Claro / Oscuro persistente:** interruptor Sol / Luna en la barra superior (`localStorage: nexo_admin_theme`) aplicado sin parpadeo antes del pintado en [`layouts/admin.blade.php`](../resources/views/layouts/admin.blade.php).
2. **Generador automático de SKU por categoría ([`Product.php`](../app/Models/Product.php), [`ProductController.php`](../app/Http/Controllers/ProductController.php), [`form.blade.php`](../resources/views/admin/products/form.blade.php)):**
   - Al elegir categoría al crear o editar un producto, calcula el correlativo estándar `PREFIJO-NNN` (`ABR`, `LAC`, `BEB`, `PAN`, `DES`, `LIM`, `SNK`, `CUI`, o 3 letras ASCII automáticas para categorías nuevas como `CON`, `PEL`) evitando colisiones en BD.
   - Expone `GET /admin/productos/siguiente-sku` para recalcular en tiempo real y autocompleta en backend si el campo se envía vacío.
3. **Exportación Excel real `.xlsx` ([`StyledXlsxExporter.php`](../app/Services/StyledXlsxExporter.php), [`ExportController.php`](../app/Http/Controllers/ExportController.php)):**
   - Genera libros OOXML reales con estilos OpenXML (título de bodega, fecha, KPIs, encabezados verde/tinta, cebrado de filas, moneda `S/`, porcentajes y ajuste de ancho de columnas) sin dependencias externas pesadas.
4. **Editor Web en vivo (`/admin/sitio`):** edita todas las secciones (`home`, `banner`, `about`, `contact`, `faq`) con columnas reales en `site_sections`, constructor visual de preguntas frecuentes y vista previa real en `<iframe>` (`/?preview=1`) sincronizada vía `postMessage`.

---

## 4. Arquitectura de Rendimiento y Caché

- **Cachés seguras de arreglos planos (`CACHE_STORE=file`):** Laravel configura `serializable_classes => false`, por lo que `SiteController` (`site:home_payload_v2`), `DashboardController` (`admin:dashboard_kpis_v2`), `ProductController`/`InventoryController` (`catalog:category_filter_names_v2`), `AppServiceProvider` (`admin:nav_badges_v1`) y `Product` (`products:existing_images_v1`) almacenan únicamente arreglos de escalares.
- **Invalidación automática:** los eventos de modelo (`Product`, `Category`, `SiteSection`, `Sale`, `Client`, `Supplier`, `SupplierPurchase`, `ContactSubmission`) y los flujos de caja (`PosController::checkout`, `SaleController::store`) limpian las claves afectadas al instante.
- **Índices MySQL:** migración `2026_11_30_000001_add_admin_performance_indexes.php` sobre columnas filtradas y ordenadas con frecuencia.

---

## 5. Solución rápida de problemas en una PC nueva

| Síntoma | Causa probable | Solución |
|---|---|---|
| `SQLSTATE[HY000] [2002]` al migrar o iniciar | MySQL de Laragon/XAMPP está apagado | Iniciar MySQL en Laragon/XAMPP y reintentar `php scripts/bootstrap-db.php` |
| La página carga sin estilos o falla el POS | Faltan dependencias Node o compilación Vite | Ejecutar `npm ci && npm run build` |
| Error `No application encryption key has been specified` | Falta `APP_KEY` en `.env` | Ejecutar `php artisan key:generate` |
| `php artisan test` intenta usar MySQL en vez de SQLite | Existe `bootstrap/cache/config.php` cacheado | Ejecutar `php artisan config:clear` |
| No ves cambios en vistas tras editar Blade | Caché de vistas compiladas | Ejecutar `php artisan view:clear` |
| Fotos de productos nuevas muestran imagen genérica | No se copió `public/images/products/` | Copiar toda la carpeta `public/images/products/` junto con el proyecto |

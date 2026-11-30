<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_newly_added_product_does_not_appear_on_public_home_page(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $category = Category::create(['name' => 'Abarrotes', 'color' => 'amber', 'active' => true]);

        // Create product via admin panel
        $response = $this->post(route('admin.products.store'), [
            'name' => 'Arroz Costeño Privado',
            'sku' => 'ARR-999',
            'category_id' => $category->id,
            'unit' => 'kg',
            'cost' => 3.50,
            'unit_expense' => 0.50,
            'margin' => 25,
            'stock' => 50,
            'low_stock_at' => 10,
            'active' => 1,
            // is_public is omitted / false
        ]);

        $response->assertRedirect(route('admin.products.index'));

        // Verify product exists in database with is_public = false
        $this->assertDatabaseHas('products', [
            'name' => 'Arroz Costeño Privado',
            'is_public' => false,
            'category' => 'Abarrotes',
        ]);

        // Verify it is visible in the admin inventory
        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Arroz Costeño Privado');

        // Logout and verify it does NOT appear on the public home page
        auth()->logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Arroz Costeño Privado');
    }

    public function test_authenticated_user_can_view_product_detail_sheet(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $category = Category::create(['name' => 'Lácteos', 'color' => 'sky', 'active' => true]);
        $product = Product::create([
            'name' => 'Yogurt Fresa 1L',
            'sku' => 'YOG-001',
            'category' => 'Lácteos',
            'category_id' => $category->id,
            'unit' => 'botella',
            'cost' => 4.00,
            'unit_expense' => 0.50,
            'selling_price' => 6.50,
            'stock' => 15,
            'low_stock_at' => 5,
            'active' => true,
            'is_public' => false,
        ]);

        $this->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee('Yogurt Fresa 1L')
            ->assertSee('YOG-001')
            ->assertSee('Ficha técnica');
    }

    public function test_filter_by_stock_status_works(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Product::create([
            'name' => 'Producto Agotado',
            'category' => 'Abarrotes',
            'unit' => 'unidad',
            'cost' => 2,
            'selling_price' => 3,
            'stock' => 0,
            'low_stock_at' => 5,
            'active' => true,
        ]);

        Product::create([
            'name' => 'Producto Abundante',
            'category' => 'Abarrotes',
            'unit' => 'unidad',
            'cost' => 2,
            'selling_price' => 3,
            'stock' => 100,
            'low_stock_at' => 5,
            'active' => true,
        ]);

        // Filter out of stock
        $this->get(route('admin.products.index', ['stock_status' => 'out']))
            ->assertOk()
            ->assertSee('Producto Agotado')
            ->assertDontSee('Producto Abundante');

        // Filter in stock
        $this->get(route('admin.products.index', ['stock_status' => 'in_stock']))
            ->assertOk()
            ->assertSee('Producto Abundante')
            ->assertDontSee('Producto Agotado');
    }

    public function test_home_renders_flip_card_with_image_path_and_dynamic_sku_whatsapp_link(): void
    {
        SiteSection::query()->updateOrCreate(
            ['section' => 'contact'],
            ['title' => 'Contacto', 'whatsapp' => '51987654321', 'active' => true, 'sort_order' => 4]
        );

        Product::query()->create([
            'name' => 'Aceite Vegetal Primor 1 L',
            'sku' => 'ABR-002',
            'image_path' => 'images/products/abr-002.jpg',
            'category' => 'Abarrotes',
            'unit' => 'botella',
            'cost' => 8.10,
            'unit_expense' => 0.30,
            'selling_price' => 11.20,
            'stock' => 10,
            'low_stock_at' => 4,
            'active' => true,
            'is_public' => true,
        ]);

        $expectedMsg = 'Hola Bodega Los Olivos, quiero pedir el producto: Aceite Vegetal Primor 1 L (SKU: ABR-002) - Precio: S/ 11.20 por botella. ¿Tienen disponibilidad para coordinar mi pedido?';
        $expectedWaHref = 'https://wa.me/51987654321?text='.rawurlencode($expectedMsg);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-flip-card', false)
            ->assertSee('images/products/abr-002.jpg', false)
            ->assertSee('SKU: ABR-002')
            ->assertSee($expectedWaHref, false);
    }

    public function test_admin_product_upload_stores_file_in_products_folder_and_relative_path_in_db(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $category = Category::create(['name' => 'Bebidas', 'color' => 'emerald', 'active' => true]);
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $fakeUpload = UploadedFile::fake()->createWithContent('cafe-test.png', $tinyPng);

        $this->post(route('admin.products.store'), [
            'name' => 'Café Prueba Foto',
            'sku' => 'TST-777',
            'category_id' => $category->id,
            'unit' => 'bolsa',
            'cost' => 10.00,
            'unit_expense' => 0.50,
            'margin' => 25,
            'stock' => 12,
            'low_stock_at' => 3,
            'active' => 1,
            'is_public' => 1,
            'image' => $fakeUpload,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('sku', 'TST-777')->firstOrFail();
        $this->assertNotNull($product->image_path);
        $this->assertStringStartsWith('images/products/tst-777-', $product->image_path);
        $this->assertStringEndsWith('.png', $product->image_path);
        $fullPath = public_path($product->image_path);
        $this->assertFileExists($fullPath);

        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public function test_sku_auto_generates_standardized_prefix_and_sequence_per_category(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $abarrotes = Category::create(['name' => 'Abarrotes', 'color' => 'amber', 'active' => true]);
        $snacks = Category::create(['name' => 'Snacks y Golosinas', 'color' => 'fuchsia', 'active' => true]);
        $congelados = Category::create(['name' => 'Congelados', 'color' => 'sky', 'active' => true]);

        Product::create([
            'name' => 'Arroz Base',
            'sku' => 'ABR-005',
            'category' => 'Abarrotes',
            'category_id' => $abarrotes->id,
            'unit' => 'bolsa',
            'cost' => 10,
            'selling_price' => 15,
            'stock' => 10,
            'low_stock_at' => 3,
            'active' => true,
        ]);

        Product::create([
            'name' => 'Papas Base',
            'sku' => 'SNK-003',
            'category' => 'Snacks y Golosinas',
            'category_id' => $snacks->id,
            'unit' => 'bolsa',
            'cost' => 4,
            'selling_price' => 6,
            'stock' => 12,
            'low_stock_at' => 3,
            'active' => true,
        ]);

        // Form preloads standardized SKU map and initial next SKU for first category (Abarrotes -> ABR-006)
        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('data-product-sku-form', false)
            ->assertSee('ABR-006', false)
            ->assertSee('SNK-004', false)
            ->assertSee('CON-001', false);

        // Live JSON endpoint returns exact next standardized SKU per category
        $this->getJson(route('admin.products.next_sku', ['category_id' => $abarrotes->id]))
            ->assertOk()
            ->assertJson(['prefix' => 'ABR', 'sku' => 'ABR-006']);

        $this->getJson(route('admin.products.next_sku', ['category_id' => $snacks->id]))
            ->assertOk()
            ->assertJson(['prefix' => 'SNK', 'sku' => 'SNK-004']);

        $this->getJson(route('admin.products.next_sku', ['category_id' => $congelados->id]))
            ->assertOk()
            ->assertJson(['prefix' => 'CON', 'sku' => 'CON-001']);

        // Submitting empty SKU auto-generates standardized SKU on backend without collisions
        $this->post(route('admin.products.store'), [
            'name' => 'Helado Artesanal Lúcuma',
            'sku' => '',
            'category_id' => $congelados->id,
            'unit' => 'pote',
            'cost' => 9.00,
            'unit_expense' => 0.50,
            'margin' => 25,
            'stock' => 8,
            'low_stock_at' => 2,
            'active' => 1,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Helado Artesanal Lúcuma',
            'sku' => 'CON-001',
            'category_id' => $congelados->id,
        ]);

        // Next product in same category increments sequence to CON-002
        $this->post(route('admin.products.store'), [
            'name' => 'Choclo Desgranado Congelado',
            'sku' => '',
            'category_id' => $congelados->id,
            'unit' => 'bolsa',
            'cost' => 5.00,
            'unit_expense' => 0.20,
            'margin' => 25,
            'stock' => 15,
            'low_stock_at' => 3,
            'active' => 1,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Choclo Desgranado Congelado',
            'sku' => 'CON-002',
            'category_id' => $congelados->id,
        ]);
    }

    public function test_home_catalog_paginates_cards_and_supports_search_by_name_accent_insensitive_and_sku(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            Product::create([
                'name' => sprintf('Abarrote Especial %02d', $i),
                'sku' => sprintf('ABR-%03d', $i),
                'category' => 'Abarrotes',
                'unit' => 'bolsa',
                'cost' => 5.00,
                'selling_price' => 8.50,
                'stock' => 20,
                'low_stock_at' => 4,
                'active' => true,
                'is_public' => true,
            ]);
        }

        Product::create([
            'name' => 'Café Orgánico Chanchamayo 250 g',
            'sku' => 'BEB-099',
            'category' => 'Bebidas',
            'unit' => 'bolsa',
            'cost' => 14.00,
            'selling_price' => 21.00,
            'stock' => 12,
            'low_stock_at' => 3,
            'active' => true,
            'is_public' => true,
        ]);

        // Page 1 renders only 8 cards (no overload), search bar, and pagination
        $page1 = $this->get(route('home'))->assertOk();
        $page1->assertSee('data-catalog-search', false)
            ->assertSee('data-catalog-pagination', false)
            ->assertSee('Página 1 de 2')
            ->assertSee('Mostrando 1–8 de 12 productos');
        $this->assertSame(8, substr_count($page1->getContent(), 'data-flip-card'));

        // Page 2 renders the remaining 4 cards
        $page2 = $this->get(route('home', ['page' => 2]))->assertOk();
        $page2->assertSee('Página 2 de 2')
            ->assertSee('Mostrando 9–12 de 12 productos')
            ->assertSee('Café Orgánico Chanchamayo 250 g');
        $this->assertSame(4, substr_count($page2->getContent(), 'data-flip-card'));

        // Accent-insensitive search finds Café when searching "cafe"
        $searchName = $this->get(route('home', ['q' => 'cafe']))->assertOk();
        $searchName->assertSee('Café Orgánico Chanchamayo 250 g')
            ->assertSee('Mostrando 1–1 de 1 producto');
        $this->assertSame(1, substr_count($searchName->getContent(), 'data-flip-card'));

        // Search by SKU works accurately
        $searchSku = $this->get(route('home', ['q' => 'BEB-099']))->assertOk();
        $searchSku->assertSee('Café Orgánico Chanchamayo 250 g');
        $this->assertSame(1, substr_count($searchSku->getContent(), 'data-flip-card'));

        // Empty search state displays clean fallback
        $emptySearch = $this->get(route('home', ['q' => 'ProductoInexistenteXYZ']))->assertOk();
        $emptySearch->assertSee('No encontramos productos');
        $this->assertSame(0, substr_count($emptySearch->getContent(), 'data-flip-card'));
    }

    public function test_new_active_category_without_products_appears_on_home_and_shows_sold_out_notice(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Existing public product in Abarrotes
        $abarrotes = Category::create(['name' => 'Abarrotes', 'color' => 'amber', 'active' => true]);
        Product::create([
            'name' => 'Arroz Costeño 5 kg',
            'sku' => 'ABR-001',
            'category' => 'Abarrotes',
            'category_id' => $abarrotes->id,
            'unit' => 'bolsa',
            'cost' => 17.50,
            'selling_price' => 23.50,
            'stock' => 10,
            'low_stock_at' => 3,
            'active' => true,
            'is_public' => true,
        ]);

        // Admin adds a brand-new active category without any products, plus an inactive category
        $this->post(route('admin.categories.store'), [
            'name' => 'Frutas y Verduras',
            'description' => 'Productos frescos de temporada',
            'color' => 'emerald',
            'active' => 1,
        ])->assertRedirect(route('admin.categories.index'));

        Category::create(['name' => 'Categoría Inactiva', 'color' => 'rose', 'active' => false]);

        auth()->logout();

        // Home immediately lists the new active category (cache auto-invalidated) and hides inactive ones
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-category-filter="Frutas y Verduras"', false)
            ->assertDontSee('Categoría Inactiva');

        // Filtering by the empty category displays the visitor-friendly sold-out notice
        $emptyCategoryResponse = $this->get(route('home', ['cat' => 'Frutas y Verduras']))
            ->assertOk()
            ->assertSee('Por el momento esta categoría está agotada')
            ->assertSee('Este producto por el momento está agotado')
            ->assertSee('Frutas y Verduras · Agotado por el momento');

        $this->assertSame(0, substr_count($emptyCategoryResponse->getContent(), 'data-flip-card'));
    }
}

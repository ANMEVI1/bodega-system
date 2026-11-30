<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\PosSale;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\LocalSpeechService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PosModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['name' => 'Admin POS']));
    }

    public function test_home_hides_pos_for_guests_and_panel_login_opens_admin_with_direct_pos_access(): void
    {
        Auth::logout();
        $this->withoutVite();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('site.pos'), false)
            ->assertDontSee('Punto de Venta')
            ->assertSee(route('login', ['panel' => 1]), false);

        // Hitting POS while logged out sets intended URL to /punto-de-venta
        $this->get(route('site.pos'))->assertRedirect(route('login'));

        // Choosing direct Panel Admin login clears stale POS intended redirect
        $admin = User::factory()->create([
            'email' => 'panel.direct@bodega.pe',
            'password' => 'SecretPass123!',
        ]);

        $this->get(route('login', ['panel' => 1]))->assertOk();
        $this->post(route('login.store'), [
            'email' => 'panel.direct@bodega.pe',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('site.pos'), false)
            ->assertSee('Abrir Punto de Venta');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('site.pos'), false)
            ->assertSee('Punto de Venta');

        $almacenero = User::factory()->withRole('almacenero')->create();
        $this->actingAs($almacenero);
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('site.pos'), false);
    }

    public function test_pos_routes_require_authentication_and_authorized_role(): void
    {
        Auth::logout();
        $this->withoutVite();

        // Guest users are redirected to /login on web POS routes and receive 401 on POS JSON APIs
        $this->get(route('site.pos'))->assertRedirect(route('login'));
        $this->get('/pos')->assertRedirect(route('login'));
        $this->getJson('/api/pos/catalogo')->assertStatus(401);
        $this->getJson('/api/pos/clientes')->assertStatus(401);
        $this->getJson('/api/pos/ai-status')->assertStatus(401);
        $this->postJson('/api/pos/ai-cart', ['mensaje' => '1 arroz'])->assertStatus(401);
        $this->postJson('/api/pos/checkout', ['items' => []])->assertStatus(401);

        Role::syncSystemCatalog();

        // Roles without pos.use or sales.create (e.g. almacenero, consulta) receive 403 Forbidden
        $almacenero = User::factory()->withRole('almacenero')->create(['name' => 'Operador Almacén']);
        $this->actingAs($almacenero);
        $this->get(route('site.pos'))->assertForbidden();
        $this->getJson('/api/pos/catalogo')->assertForbidden();
        $this->getJson('/api/pos/clientes')->assertForbidden();
        $this->postJson('/api/pos/ai-cart', ['mensaje' => '1 arroz'])->assertForbidden();
        $this->postJson('/api/pos/checkout', ['items' => []])->assertForbidden();

        // Cajero role has pos.use & sales.create and can access POS
        $cajero = User::factory()->withRole('cajero')->create(['name' => 'Valeria Caja']);
        $this->actingAs($cajero);
        $this->get(route('site.pos'))
            ->assertOk()
            ->assertSee('data-operator-name="Valeria Caja"', false);
        $this->getJson('/api/pos/catalogo')->assertOk();
        $this->getJson('/api/pos/clientes')->assertOk();
    }

    public function test_pos_page_renders_root_and_home_includes_pos_link(): void
    {
        $this->withoutVite();

        $this->get(route('site.pos'))
            ->assertOk()
            ->assertSee('id="pos-root"', false)
            ->assertSee('name="csrf-token"', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('site.pos'), false);
    }

    public function test_pos_alias_redirects_to_punto_de_venta(): void
    {
        $this->get('/pos')
            ->assertStatus(301)
            ->assertRedirect(route('site.pos'));
    }

    public function test_catalogo_returns_active_products_and_sorted_categories(): void
    {
        $lacteos = Category::query()->create(['name' => 'Lácteos', 'active' => true]);
        $abarrotes = Category::query()->create(['name' => 'Abarrotes', 'active' => true]);

        Product::query()->create([
            'name' => 'Leche Gloria Azul 400g',
            'sku' => 'LAC-001',
            'category' => 'Lácteos',
            'category_id' => $lacteos->id,
            'unit' => 'lata',
            'cost' => 3.50,
            'unit_expense' => 0.20,
            'selling_price' => 4.80,
            'stock' => 4,
            'low_stock_at' => 5,
            'active' => true,
            'is_public' => true,
        ]);

        Product::query()->create([
            'name' => 'Arroz Costeño 1kg',
            'sku' => 'ABA-001',
            'category' => 'Abarrotes',
            'category_id' => $abarrotes->id,
            'unit' => 'bolsa',
            'cost' => 3.80,
            'unit_expense' => 0.10,
            'selling_price' => 5.20,
            'stock' => 20,
            'low_stock_at' => 5,
            'active' => true,
            'is_public' => true,
        ]);

        Product::query()->create([
            'name' => 'Producto Descontinuado',
            'sku' => 'INA-001',
            'category' => 'Bebidas',
            'unit' => 'unidad',
            'cost' => 1.00,
            'unit_expense' => 0,
            'selling_price' => 2.00,
            'stock' => 10,
            'low_stock_at' => 2,
            'active' => false,
            'is_public' => false,
        ]);

        $response = $this->getJson('/api/pos/catalogo');

        $response->assertOk()
            ->assertJsonCount(2, 'data.productos')
            ->assertJsonStructure([
                'data' => [
                    'productos' => [
                        '*' => [
                            'id',
                            'codigoSku',
                            'nombre',
                            'categoria',
                            'precioCompra',
                            'precioVenta',
                            'stockActual',
                            'stockMinimo',
                            'unidadMedida',
                            'bajoStock',
                            'creadoEn',
                            'actualizadoEn',
                        ],
                    ],
                    'categorias',
                ],
            ]);

        $this->assertSame(['Abarrotes', 'Lácteos'], $response->json('data.categorias'));
        $this->assertTrue($response->json('data.productos.1.bajoStock'));
        $this->assertFalse($response->json('data.productos.0.bajoStock'));
        $this->assertIsString($response->json('data.productos.0.codigoSku'));
    }

    public function test_catalogo_normalizes_nullable_sku_to_empty_string(): void
    {
        Product::query()->create([
            'name' => 'Producto Sin SKU',
            'sku' => null,
            'category' => 'General',
            'unit' => 'unidad',
            'cost' => 1.00,
            'unit_expense' => 0,
            'selling_price' => 2.50,
            'stock' => 5,
            'low_stock_at' => 1,
            'active' => true,
            'is_public' => true,
        ]);

        $this->getJson('/api/pos/catalogo')
            ->assertOk()
            ->assertJsonPath('data.productos.0.codigoSku', '');
    }

    public function test_clientes_returns_clients_with_pending_balance_and_meta(): void
    {
        Client::query()->create([
            'name' => 'Carlos Ramos',
            'phone' => '51987654321',
            'document_number' => '45678912',
            'notes' => 'Cliente frecuente',
            'status' => 'active',
            'pending_balance' => 18.50,
        ]);

        $response = $this->getJson('/api/pos/clientes');

        $response->assertOk()
            ->assertJsonPath('meta.page', 1)
            ->assertJsonPath('meta.pageSize', 100)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nombre', 'Carlos Ramos')
            ->assertJsonPath('data.0.telefono', '51987654321')
            ->assertJsonPath('data.0.documento', '45678912');

        $this->assertEquals(18.50, (float) $response->json('data.0.saldoPendiente'));
    }

    public function test_ai_cart_parses_ollama_json_response(): void
    {
        $gaseosa = Product::query()->create([
            'name' => 'Inca Kola 1.5L',
            'sku' => 'BEB-001',
            'category' => 'Bebidas',
            'unit' => 'botella',
            'cost' => 4.50,
            'unit_expense' => 0,
            'selling_price' => 6.50,
            'stock' => 12,
            'low_stock_at' => 3,
            'active' => true,
            'is_public' => true,
        ]);

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'items' => [
                            [
                                'productoId' => $gaseosa->id,
                                'nombre' => 'Inca Kola 1.5L',
                                'cantidad' => 2,
                            ],
                        ],
                        'noEncontrados' => [],
                        'metodoPago' => 'YAPE',
                        'advertencias' => [],
                        'mensaje' => 'Agregué 2 Inca Kola 1.5L al carrito.',
                    ], JSON_THROW_ON_ERROR),
                ],
                'prompt_eval_count' => 120,
                'eval_count' => 45,
            ], 200),
        ]);

        $response = $this->postJson('/api/pos/ai-cart', [
            'mensaje' => 'Dame 2 Inca Kola y pago con yape',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.items.0.productoId', $gaseosa->id)
            ->assertJsonPath('data.items.0.nombreProducto', 'Inca Kola 1.5L')
            ->assertJsonPath('data.items.0.excedeStock', false)
            ->assertJsonPath('data.metodoPagoDetectado', 'YAPE')
            ->assertJsonPath('data.requiere_confirmacion', true)
            ->assertJsonPath('data.tokensUsados', 165);

        $this->assertEquals(13.00, (float) $response->json('data.subtotalEstimado'));
        $this->assertNotEmpty($response->json('data.mensaje_voz'));
    }

    public function test_ai_cart_resolves_peruvian_slang_fallback_chelas(): void
    {
        $cerveza = Product::query()->create([
            'name' => 'Cerveza Pilsen Callao 630ml',
            'sku' => 'BEB-010',
            'category' => 'Bebidas',
            'unit' => 'botella',
            'cost' => 5.00,
            'unit_expense' => 0,
            'selling_price' => 7.50,
            'stock' => 24,
            'low_stock_at' => 6,
            'active' => true,
            'is_public' => true,
        ]);

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'items' => [],
                        'noEncontrados' => ['chelas'],
                        'metodoPago' => null,
                        'advertencias' => [],
                        'mensaje' => 'No encontré chelas.',
                    ], JSON_THROW_ON_ERROR),
                ],
                'prompt_eval_count' => 80,
                'eval_count' => 20,
            ], 200),
        ]);

        $response = $this->postJson('/api/pos/ai-cart', [
            'mensaje' => 'Ponme 2 chelas heladas',
        ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.productoId', $cerveza->id)
            ->assertJsonPath('data.noEncontrados', []);

        $this->assertEquals(2.0, (float) $response->json('data.items.0.cantidad'));
        $this->assertEquals(15.0, (float) $response->json('data.subtotalEstimado'));
    }

    public function test_ai_cart_returns_503_when_ollama_connection_fails(): void
    {
        Product::query()->create([
            'name' => 'Pan Francés',
            'category' => 'Panadería',
            'unit' => 'unidad',
            'cost' => 0.20,
            'unit_expense' => 0,
            'selling_price' => 0.40,
            'stock' => 50,
            'low_stock_at' => 10,
            'active' => true,
        ]);

        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->postJson('/api/pos/ai-cart', ['mensaje' => '2 panes'])
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'IA_OLLAMA_NO_DISPONIBLE');
    }

    public function test_ai_cart_returns_504_when_ollama_times_out(): void
    {
        Product::query()->create([
            'name' => 'Pan Francés',
            'category' => 'Panadería',
            'unit' => 'unidad',
            'cost' => 0.20,
            'unit_expense' => 0,
            'selling_price' => 0.40,
            'stock' => 50,
            'low_stock_at' => 10,
            'active' => true,
        ]);

        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out after 90000 milliseconds'));

        $this->postJson('/api/pos/ai-cart', ['mensaje' => '2 panes'])
            ->assertStatus(504)
            ->assertJsonPath('error.code', 'IA_TIMEOUT');
    }

    public function test_checkout_efectivo_calculates_change_decrements_stock_and_creates_mirror_sale(): void
    {
        $product = Product::query()->create([
            'name' => 'Aceite Primor 1L',
            'sku' => 'ABA-020',
            'category' => 'Abarrotes',
            'unit' => 'botella',
            'cost' => 6.00,
            'unit_expense' => 1.00,
            'selling_price' => 10.00,
            'stock' => 5,
            'low_stock_at' => 3,
            'active' => true,
        ]);

        $response = $this->postJson('/api/pos/checkout', [
            'items' => [
                [
                    'productoId' => $product->id,
                    'cantidad' => 3,
                ],
            ],
            'metodoPago' => 'EFECTIVO',
            'montoRecibido' => 50,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.pago.metodoPago', 'EFECTIVO')
            ->assertJsonCount(1, 'data.alertasStock')
            ->assertJsonPath('data.alertasStock.0.productoId', $product->id);

        $this->assertEquals(30.0, (float) $response->json('data.venta.total'));
        $this->assertEquals(50.0, (float) $response->json('data.pago.montoRecibido'));
        $this->assertEquals(20.0, (float) $response->json('data.pago.vuelto'));

        $product->refresh();
        $this->assertEquals(2.0, (float) $product->stock);

        $this->assertDatabaseCount('pos_sales', 1);
        $this->assertDatabaseCount('pos_sale_items', 1);
        $this->assertDatabaseHas('sales', [
            'product_id' => $product->id,
            'status' => 'paid',
        ]);

        $mirrorSale = Sale::query()->firstOrFail();
        $this->assertEquals(7.0, (float) $mirrorSale->unit_cost);
        $this->assertEquals(30.0, (float) $mirrorSale->total);
    }

    public function test_checkout_fiado_requires_client_and_increments_pending_balance(): void
    {
        $product = Product::query()->create([
            'name' => 'Azúcar Rubia 1kg',
            'category' => 'Abarrotes',
            'unit' => 'bolsa',
            'cost' => 3.00,
            'unit_expense' => 0,
            'selling_price' => 4.50,
            'stock' => 10,
            'low_stock_at' => 2,
            'active' => true,
        ]);

        $this->postJson('/api/pos/checkout', [
            'items' => [
                ['productoId' => $product->id, 'cantidad' => 2],
            ],
            'metodoPago' => 'FIADO',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CLIENTE_REQUERIDO');

        $response = $this->postJson('/api/pos/checkout', [
            'items' => [
                ['productoId' => $product->id, 'cantidad' => 2],
            ],
            'metodoPago' => 'FIADO',
            'clienteNombre' => 'María Vecina',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.venta.metodoPago', 'FIADO')
            ->assertJsonPath('data.venta.clienteNombre', 'María Vecina');

        $client = Client::query()->where('name', 'María Vecina')->firstOrFail();
        $this->assertSame('active', $client->status);
        $this->assertSame('pos', $client->source);
        $this->assertEquals(9.0, (float) $client->pending_balance);

        $this->assertDatabaseHas('sales', [
            'product_id' => $product->id,
            'client_id' => $client->id,
            'status' => 'pending',
        ]);
    }

    public function test_checkout_free_sale_item_without_product_id(): void
    {
        $response = $this->postJson('/api/pos/checkout', [
            'items' => [
                [
                    'productoId' => null,
                    'nombreProducto' => 'Bolsa de hielo',
                    'cantidad' => 2,
                    'precioUnitario' => 3.50,
                ],
            ],
            'metodoPago' => 'YAPE',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.venta.items.0.productoId', null)
            ->assertJsonPath('data.venta.items.0.nombreProducto', 'Bolsa de hielo');

        $this->assertEquals(7.0, (float) $response->json('data.venta.total'));
        $this->assertDatabaseHas('pos_sale_items', [
            'product_id' => null,
            'product_name' => 'Bolsa de hielo',
        ]);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_checkout_returns_409_when_stock_is_insufficient(): void
    {
        $product = Product::query()->create([
            'name' => 'Atún Florida',
            'category' => 'Abarrotes',
            'unit' => 'lata',
            'cost' => 4.00,
            'unit_expense' => 0,
            'selling_price' => 6.00,
            'stock' => 2,
            'low_stock_at' => 1,
            'active' => true,
        ]);

        $this->postJson('/api/pos/checkout', [
            'items' => [
                ['productoId' => $product->id, 'cantidad' => 5],
            ],
            'metodoPago' => 'EFECTIVO',
            'montoRecibido' => 50,
        ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'STOCK_INSUFICIENTE');

        $product->refresh();
        $this->assertEquals(2.0, (float) $product->stock);
        $this->assertSame(0, PosSale::query()->count());
    }

    public function test_checkout_returns_422_when_cash_amount_received_is_insufficient(): void
    {
        $product = Product::query()->create([
            'name' => 'Fideos Don Vittorio',
            'category' => 'Abarrotes',
            'unit' => 'bolsa',
            'cost' => 2.50,
            'unit_expense' => 0,
            'selling_price' => 4.00,
            'stock' => 10,
            'low_stock_at' => 2,
            'active' => true,
        ]);

        $this->postJson('/api/pos/checkout', [
            'items' => [
                ['productoId' => $product->id, 'cantidad' => 5],
            ],
            'metodoPago' => 'EFECTIVO',
            'montoRecibido' => 15,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'MONTO_INSUFICIENTE');

        $product->refresh();
        $this->assertEquals(10.0, (float) $product->stock);
        $this->assertSame(0, PosSale::query()->count());
    }

    public function test_ollama_uses_qwen25_3b_optimized_options_and_ai_status_endpoint(): void
    {
        $product = Product::query()->create([
            'name' => 'Azúcar Rubia 1kg',
            'category' => 'Abarrotes',
            'unit' => 'bolsa',
            'cost' => 3.00,
            'unit_expense' => 0,
            'selling_price' => 4.20,
            'stock' => 20,
            'low_stock_at' => 4,
            'active' => true,
        ]);

        Http::fake([
            'http://127.0.0.1:11434/api/tags' => Http::response([
                'models' => [
                    ['name' => 'qwen2.5:3b'],
                ],
            ], 200),
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'items' => [
                            ['productoId' => $product->id, 'nombre' => 'Azúcar Rubia 1kg', 'cantidad' => 1],
                        ],
                        'noEncontrados' => [],
                        'metodoPago' => 'EFECTIVO',
                        'advertencias' => [],
                        'mensaje' => 'Agregado.',
                    ], JSON_THROW_ON_ERROR),
                ],
                'prompt_eval_count' => 60,
                'eval_count' => 20,
            ], 200),
        ]);

        $this->getJson('/api/pos/ai-status')
            ->assertOk()
            ->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.model', 'qwen2.5:3b')
            ->assertJsonPath('data.modelAvailable', true);

        $this->postJson('/api/pos/ai-cart', ['mensaje' => '1 azucar rubia'])
            ->assertOk();

        Http::assertSent(function ($request): bool {
            if ($request->url() !== 'http://127.0.0.1:11434/api/chat') {
                return false;
            }

            $body = $request->data();

            return ($body['model'] ?? null) === 'qwen2.5:3b'
                && ($body['options']['num_ctx'] ?? null) === 2048
                && ($body['options']['num_predict'] ?? null) === 512
                && (float) ($body['options']['temperature'] ?? -1) === 0.05;
        });
    }

    public function test_ai_cart_and_status_report_missing_qwen_model_cleanly(): void
    {
        Product::query()->create([
            'name' => 'Sal de Mesa 1kg',
            'category' => 'Abarrotes',
            'unit' => 'bolsa',
            'cost' => 1.00,
            'unit_expense' => 0,
            'selling_price' => 2.00,
            'stock' => 10,
            'low_stock_at' => 2,
            'active' => true,
        ]);

        Http::fake([
            'http://127.0.0.1:11434/api/tags' => Http::response([
                'models' => [
                    ['name' => 'qwen2.5:14b'],
                ],
            ], 200),
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'error' => "model 'qwen2.5:3b' not found",
            ], 404),
        ]);

        $this->getJson('/api/pos/ai-status')
            ->assertStatus(503)
            ->assertJsonPath('data.status', 'model_missing')
            ->assertJsonPath('data.modelAvailable', false);

        $this->postJson('/api/pos/ai-cart', ['mensaje' => '1 sal'])
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'IA_MODELO_NO_DISPONIBLE');
    }

    public function test_stt_endpoint_transcribes_valid_wav_and_rejects_invalid_audio(): void
    {
        $invalidFile = UploadedFile::fake()->createWithContent('bad.wav', 'not-a-riff-wave');
        $this->post('/api/pos/stt', ['audio' => $invalidFile], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'STT_ERROR');

        $this->mock(LocalSpeechService::class, function ($mock): void {
            $mock->shouldReceive('transcribeWavBytes')
                ->twice()
                ->andReturn([
                    'text' => 'dame dos arroz extra costeño y un aceite',
                    'confidence' => 0.88,
                    'engine' => 'windows-sapi',
                ]);
        });

        $header = "RIFF\x24\x00\x00\x00WAVEfmt \x10\x00\x00\x00\x01\x00\x01\x00\x80\x3e\x00\x00\x00\x7d\x00\x00\x02\x00\x10\x00data\x00\x00\x00\x00";
        $wavFile = UploadedFile::fake()->createWithContent('voz.wav', $header);

        $this->post('/api/pos/stt', ['audio' => $wavFile], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.text', 'dame dos arroz extra costeño y un aceite')
            ->assertJsonPath('data.engine', 'windows-sapi');

        $this->postJson('/api/pos/stt', ['audioBase64' => base64_encode($header)])
            ->assertOk()
            ->assertJsonPath('data.text', 'dame dos arroz extra costeño y un aceite')
            ->assertJsonPath('data.engine', 'windows-sapi');
    }

    public function test_ai_cart_uses_local_nlp_fallback_when_enabled_and_ollama_is_offline(): void
    {
        config(['services.ollama.fallback_local' => true]);

        $arroz = Product::query()->create([
            'name' => 'Arroz Extra Costeño 5 kg',
            'category' => 'Abarrotes',
            'unit' => 'bolsa',
            'cost' => 18.00,
            'unit_expense' => 0,
            'selling_price' => 23.50,
            'stock' => 28,
            'low_stock_at' => 5,
            'active' => true,
        ]);

        $azucar = Product::query()->create([
            'name' => 'Azúcar Rubia Cartavio 1 kg',
            'category' => 'Abarrotes',
            'unit' => 'bolsa',
            'cost' => 3.50,
            'unit_expense' => 0,
            'selling_price' => 4.80,
            'stock' => 42,
            'low_stock_at' => 8,
            'active' => true,
        ]);

        $galleta = Product::query()->create([
            'name' => 'Galletas Integrales Avena y Miel',
            'category' => 'Snacks y Golosinas',
            'unit' => 'paquete',
            'cost' => 1.80,
            'unit_expense' => 0,
            'selling_price' => 3.00,
            'stock' => 22,
            'low_stock_at' => 5,
            'active' => true,
        ]);

        $cerveza = Product::query()->create([
            'name' => 'Cerveza Pilsen Callao 630 ml',
            'category' => 'Bebidas',
            'unit' => 'botella',
            'cost' => 5.50,
            'unit_expense' => 0,
            'selling_price' => 7.50,
            'stock' => 24,
            'low_stock_at' => 6,
            'active' => true,
        ]);

        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $this->getJson('/api/pos/ai-status')
            ->assertStatus(503)
            ->assertJsonPath('data.fallbackLocal', true)
            ->assertJsonPath('data.status', 'unreachable');

        $response = $this->postJson('/api/pos/ai-cart', [
            'mensaje' => 'dame 2 arroces extra costeño, medio kilo de azúcar rubia y galletas integrales avena y miel con yape',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.modoLocal', true)
            ->assertJsonPath('data.metodoPagoDetectado', 'YAPE')
            ->assertJsonPath('data.requiere_confirmacion', true)
            ->assertJsonCount(3, 'data.items')
            ->assertJsonPath('data.items.0.productoId', $arroz->id)
            ->assertJsonPath('data.items.1.productoId', $azucar->id)
            ->assertJsonPath('data.items.2.productoId', $galleta->id)
            ->assertJsonPath('data.noEncontrados', []);

        $this->assertEquals(2.0, (float) $response->json('data.items.0.cantidad'));
        $this->assertEquals(0.5, (float) $response->json('data.items.1.cantidad'));
        $this->assertEquals(1.0, (float) $response->json('data.items.2.cantidad'));
        $this->assertEquals(52.40, (float) $response->json('data.subtotalEstimado'));

        $slangResponse = $this->postJson('/api/pos/ai-cart', [
            'mensaje' => 'ponme dos chelas heladas y 1 producto inexistente pago con plin',
        ]);

        $slangResponse->assertOk()
            ->assertJsonPath('data.modoLocal', true)
            ->assertJsonPath('data.metodoPagoDetectado', 'PLIN')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.productoId', $cerveza->id)
            ->assertJsonPath('data.noEncontrados', ['producto inexistente']);
    }
}

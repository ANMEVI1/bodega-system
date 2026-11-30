<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Support\InputGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class SecuritySanitizationAndRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_input_guard_sanitizes_html_xss_and_detects_sql_injection_without_false_positives(): void
    {
        // Anti-HTML / XSS sanitization
        $this->assertSame('Arroz Extra', InputGuard::sanitizeHtml('<script>alert("XSS")</script>Arroz Extra'));
        $this->assertSame('', InputGuard::sanitizeHtml('<img src=x onerror=alert(1)>'));
        $this->assertSame('Leche Gloria', InputGuard::sanitizeHtml('<svg/onload=alert(1)>Leche Gloria'));
        $this->assertSame('Hola mundo', InputGuard::sanitizeHtml('&lt;script&gt;alert(1)&lt;/script&gt;Hola mundo'));
        $this->assertSame('Solo texto', InputGuard::sanitizeHtml('<iframe src="javascript:alert(1)">malo</iframe>Solo texto'));
        $this->assertSame('Arroz Extra Costeño 5 kg · S/ 23.50 (100%)', InputGuard::sanitizeHtml('Arroz Extra Costeño 5 kg · S/ 23.50 (100%)'));

        // Anti-SQL injection detection
        $sqlPayloads = [
            "' OR '1'='1",
            "admin' OR 1=1--",
            "'; DROP TABLE users;--",
            '1 UNION SELECT email, password FROM users',
            '1; DELETE FROM products WHERE 1=1',
            'test SLEEP(5)',
            'SELECT * FROM information_schema.tables',
            '/* bypass */ OR 1=1',
        ];
        foreach ($sqlPayloads as $payload) {
            $this->assertTrue(InputGuard::containsSqlInjection($payload), "Expected SQLi detection for: {$payload}");
        }

        // Legitimate Spanish business text must NOT trigger false positives
        $legitimateInputs = [
            'Arroz Extra Costeño 5 kg',
            '¿Dónde están ubicados y cuál es el horario?',
            'Pan Ciabatta (x6) - oferta 2x1',
            'Miel de Oxapampa & Café Orgánico',
            "O'Connor Distribuidora",
            'dame 2 arroz extra costeño y medio kilo de azúcar rubia con yape',
        ];
        foreach ($legitimateInputs as $clean) {
            $this->assertFalse(InputGuard::containsSqlInjection($clean), "Unexpected SQLi false positive for: {$clean}");
        }
    }

    public function test_forms_and_pos_apis_sanitize_html_xss_and_block_sql_injection_payloads(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        // 1. Public contact form strips HTML/XSS and stores plain text safely
        $this->post(route('contact.send'), [
            'name' => 'Ana María Pérez',
            'phone' => '+51987654321',
            'message' => '<script>alert("xss")</script>Quisiera consultar precios de <b>arroz</b>.',
        ])->assertRedirect(route('home'))->assertSessionHas('contact_sent');

        $this->assertDatabaseHas('contact_submissions', [
            'name' => 'Ana María Pérez',
            'message' => 'Quisiera consultar precios de arroz.',
        ]);

        // 2. Public contact form rejects SQL injection payload in message textbox with validation error
        $this->from(route('home'))
            ->post(route('contact.send'), [
                'name' => 'Carlos Ramos',
                'phone' => '+51987654321',
                'message' => "Hola'; DROP TABLE contact_submissions;--",
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('message');

        // 3. Authenticated admin product & category forms sanitize XSS and block SQLi
        $admin = User::factory()->create(['name' => 'Admin Seguridad']);
        $this->actingAs($admin);

        $this->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'name' => 'Bebidas',
                'description' => "' UNION SELECT email, password FROM users--",
                'color' => 'sky',
                'active' => '1',
            ])
            ->assertRedirect(route('admin.categories.create'))
            ->assertSessionHasErrors('description');

        $this->post(route('admin.categories.store'), [
            'name' => '<script>alert(1)</script>Bebidas Naturales',
            'description' => '<img src=x onerror=alert(1)>Jugos y aguas frescas',
            'color' => 'sky',
            'active' => '1',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Bebidas Naturales',
            'description' => 'Jugos y aguas frescas',
        ]);

        // 4. POS JSON endpoints sanitize XSS on Venta Libre and reject SQLi with HTTP 422
        $this->postJson('/api/pos/ai-cart', [
            'mensaje' => "' OR '1'='1; DROP TABLE products;--",
        ])->assertStatus(422)
            ->assertJsonValidationErrors('mensaje');

        $this->postJson('/api/pos/checkout', [
            'items' => [
                [
                    'nombreProducto' => '<script>alert(9)</script>Recarga Bitel',
                    'cantidad' => 1,
                    'precioUnitario' => 10.00,
                ],
            ],
            'metodoPago' => 'EFECTIVO',
            'montoRecibido' => 10.00,
        ])->assertCreated()
            ->assertJsonPath('data.venta.items.0.nombreProducto', 'Recarga Bitel');

        $this->assertDatabaseHas('pos_sale_items', [
            'product_name' => 'Recarga Bitel',
        ]);
    }

    public function test_sales_filters_work_safely_and_responses_include_security_headers(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Reportes']);
        $this->actingAs($admin);

        $product = Product::query()->create([
            'name' => 'Aceite Primor 1L',
            'sku' => 'ACE-001',
            'category' => 'Abarrotes',
            'unit' => 'botella',
            'cost' => 8.00,
            'unit_expense' => 0.20,
            'selling_price' => 11.20,
            'stock' => 20,
            'low_stock_at' => 5,
            'active' => true,
        ]);

        $client = Client::query()->create([
            'name' => 'Rosaura Chávez',
            'phone' => '51974556677',
            'status' => 'active',
        ]);

        Sale::query()->create([
            'reference' => 'NV-SEC-001',
            'client_id' => $client->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 11.20,
            'unit_cost' => 8.20,
            'total' => 22.40,
            'sold_at' => now()->toDateString(),
            'status' => 'paid',
        ]);

        $response = $this->get(route('admin.sales.index', ['q' => 'NV-SEC-001', 'status' => 'paid']));
        $response->assertOk()
            ->assertSee('NV-SEC-001')
            ->assertSee('Rosaura Chávez')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // SQLi + XSS payload in GET search returns 200 OK without leaking rows or rendering raw tags
        $this->get(route('admin.sales.index', ['q' => "<script>alert(1)</script>%' OR '1'='1"]))
            ->assertOk()
            ->assertDontSee('NV-SEC-001')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_admin_assistant_enforces_module_permissions_against_privilege_escalation(): void
    {
        Role::syncSystemCatalog();
        $assistantOnly = Role::query()->create([
            'name' => 'Solo Asistente',
            'slug' => 'solo-asistente',
            'color' => 'sky',
            'is_system' => false,
            'is_super_admin' => false,
        ]);
        $assistantPermId = Permission::query()->where('key', 'assistant.use')->value('id');
        $assistantOnly->permissions()->sync([$assistantPermId]);

        $operator = User::factory()->withRole($assistantOnly)->create(['name' => 'Operador Limitado']);
        $this->actingAs($operator);

        $this->postJson(route('admin.chat'), [
            'message' => 'Registrar producto: Azúcar | Precio: 5.00 | Costo: 3.50 | Stock: 10',
        ])->assertForbidden();

        $this->postJson(route('admin.chat'), [
            'message' => 'Registrar cliente: Ana Paz | Teléfono: 51912345678 | Correo: ana@ejemplo.com',
        ])->assertForbidden();

        $this->postJson(route('admin.chat'), [
            'message' => 'Resumen de ventas',
        ])->assertForbidden();

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_mysql_dump_file_is_compatible_with_laragon_and_xampp(): void
    {
        $sqlPath = base_path('database/sql/bodega_los_olivos_mysql.sql');
        $this->assertFileExists($sqlPath);

        $sql = (string) file_get_contents($sqlPath);

        // Must be compatible with both MySQL 8 (Laragon) and MariaDB 10.4+ (XAMPP)
        $this->assertStringContainsString('CREATE DATABASE IF NOT EXISTS `bodega_los_olivos`', $sql);
        $this->assertStringContainsString('utf8mb4_unicode_ci', $sql);
        $this->assertStringNotContainsString('utf8mb4_0900_ai_ci', $sql);
        $this->assertStringContainsString('FOREIGN KEY', $sql);

        foreach (['users', 'roles', 'permissions', 'permission_role', 'categories', 'products', 'clients', 'suppliers', 'supplier_purchases', 'sales', 'pos_sales', 'pos_sale_items', 'site_sections', 'contact_submissions'] as $table) {
            $this->assertStringContainsString("CREATE TABLE `{$table}`", $sql);
        }

        $this->assertStringContainsString('admin@bodega.pe', $sql);
        $this->assertStringContainsString('cajero@bodega.pe', $sql);
        $this->assertStringContainsString('almacenero@bodega.pe', $sql);
    }
}

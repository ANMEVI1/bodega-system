<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    /**
     * Seed multi-role demo accounts (Super Admin, Cajero/POS, Almacenero) and sample POS tickets
     * for immediate login and RBAC verification on MySQL (Laragon/XAMPP) and SQLite.
     */
    public function run(): void
    {
        Role::syncSystemCatalog();

        $roles = Role::query()->pluck('id', 'slug');

        $accounts = [
            [
                'name' => 'Administrador Principal',
                'email' => 'admin@bodega.pe',
                'password' => 'AdminBodega2026!',
                'role_id' => $roles['super-admin'] ?? Role::ensureDefaultAdminId(),
                'phone' => '51987654321',
                'job_title' => 'Administrador General',
                'active' => true,
            ],
            [
                'name' => 'Valeria Rojas Caja',
                'email' => 'cajero@bodega.pe',
                'password' => 'CajeroBodega2026!',
                'role_id' => $roles['cajero'] ?? null,
                'phone' => '51945112233',
                'job_title' => 'Cajera / Punto de Venta',
                'active' => true,
            ],
            [
                'name' => 'Luis Paredes Almacén',
                'email' => 'almacenero@bodega.pe',
                'password' => 'AlmacenBodega2026!',
                'role_id' => $roles['almacenero'] ?? null,
                'phone' => '51965334411',
                'job_title' => 'Encargado de Almacén y Compras',
                'active' => true,
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'role_id' => $account['role_id'],
                    'phone' => $account['phone'],
                    'job_title' => $account['job_title'],
                    'active' => $account['active'],
                    'email_verified_at' => now(),
                ]
            );
        }

        // Seed realistic POS sales & items so pos_sales / pos_sale_items relations have sample data too.
        if (PosSale::query()->count() === 0) {
            $arroz = Product::query()->where('sku', 'ABR-001')->first();
            $azucar = Product::query()->where('sku', 'ABR-003')->first();
            $leche = Product::query()->where('sku', 'LAC-001')->first();
            $cliente = Client::query()->where('phone', '51945112233')->first();

            if ($arroz && $azucar) {
                $sale1 = PosSale::query()->create([
                    'reference' => 'POS-20261128-0001',
                    'client_id' => $cliente?->id,
                    'total' => 51.80,
                    'payment_method' => 'YAPE',
                    'amount_received' => 51.80,
                    'change_amount' => 0.00,
                    'origin' => 'VOZ',
                    'sold_at' => now()->subDay(),
                ]);

                PosSaleItem::query()->create([
                    'pos_sale_id' => $sale1->id,
                    'product_id' => $arroz->id,
                    'product_name' => $arroz->name,
                    'quantity' => 2.000,
                    'unit_price' => 23.50,
                    'subtotal' => 47.00,
                ]);

                PosSaleItem::query()->create([
                    'pos_sale_id' => $sale1->id,
                    'product_id' => $azucar->id,
                    'product_name' => $azucar->name,
                    'quantity' => 1.000,
                    'unit_price' => 4.80,
                    'subtotal' => 4.80,
                ]);
            }

            if ($leche) {
                $sale2 = PosSale::query()->create([
                    'reference' => 'POS-20261129-0002',
                    'client_id' => null,
                    'total' => 13.80,
                    'payment_method' => 'EFECTIVO',
                    'amount_received' => 20.00,
                    'change_amount' => 6.20,
                    'origin' => 'MANUAL',
                    'sold_at' => now()->subHours(3),
                ]);

                PosSaleItem::query()->create([
                    'pos_sale_id' => $sale2->id,
                    'product_id' => $leche->id,
                    'product_name' => $leche->name,
                    'quantity' => 3.000,
                    'unit_price' => 4.60,
                    'subtotal' => 13.80,
                ]);
            }
        }
    }
}

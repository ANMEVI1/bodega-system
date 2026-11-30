<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StyledXlsxExporter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    private const ALLOWED_TYPES = [
        'sales',
        'clients',
        'products',
        'inventory',
        'categories',
        'suppliers',
        'contacts',
        'users',
        'roles',
    ];

    public function __invoke(Request $request, StyledXlsxExporter $xlsx): BinaryFileResponse|StreamedResponse
    {
        $type = (string) $request->query('type', '');
        abort_unless(in_array($type, self::ALLOWED_TYPES, true), 404);

        $format = strtolower((string) $request->query('format', 'xlsx'));
        $dataset = $this->buildDataset($type);
        $dateStamp = now()->format('Y-m-d');

        if ($format === 'csv') {
            return $this->downloadCsv("{$dataset['slug']}-{$dateStamp}.csv", $dataset['columns'], $dataset['rows']);
        }

        $operator = $request->user()?->name ?? 'Administrador';
        $subtitle = sprintf(
            'Generado el %s · Emitido por: %s · Registros exportados: %d',
            now()->format('d/m/Y H:i'),
            $operator,
            count($dataset['rows'])
        );

        $tempFile = $xlsx->buildTempFile(
            $dataset['sheet'],
            "NEXO BODEGA · BODEGA LOS OLIVOS — {$dataset['title']}",
            $subtitle,
            $dataset['columns'],
            $dataset['rows']
        );

        return response()->download(
            $tempFile,
            "{$dataset['slug']}-{$dateStamp}.xlsx",
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0',
            ]
        )->deleteFileAfterSend(true);
    }

    /**
     * @param  array<int, array{header: string}>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function downloadCsv(string $filename, array $columns, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fwrite($output, "sep=;\r\n");

            $headers = array_map(fn (array $col): string => $col['header'], $columns);
            fputcsv($output, $headers, ';');

            foreach ($rows as $row) {
                $plainRow = array_map(function (mixed $cell): string {
                    $val = is_array($cell) ? ($cell['text'] ?? '') : $cell;

                    return StyledXlsxExporter::safeCellText($val);
                }, $row);
                fputcsv($output, $plainRow, ';');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{slug: string, sheet: string, title: string, columns: array<int, array<string, mixed>>, rows: array<int, array<int, mixed>>}
     */
    private function buildDataset(string $type): array
    {
        return match ($type) {
            'clients' => $this->buildClientsDataset(),
            'products' => $this->buildProductsDataset(),
            'inventory' => $this->buildInventoryDataset(),
            'categories' => $this->buildCategoriesDataset(),
            'suppliers' => $this->buildSuppliersDataset(),
            'sales' => $this->buildSalesDataset(),
            'contacts' => $this->buildContactsDataset(),
            'users' => $this->buildUsersDataset(),
            'roles' => $this->buildRolesDataset(),
        };
    }

    private function buildSalesDataset(): array
    {
        $rows = [];
        Sale::query()->with(['product', 'client'])->orderByDesc('sold_at')->orderByDesc('id')->chunk(500, function ($sales) use (&$rows): void {
            foreach ($sales as $sale) {
                $profit = round((float) $sale->total - ((float) $sale->quantity * (float) $sale->unit_cost), 2);
                $statusText = $sale->status === 'paid' ? 'Pagada' : 'Pendiente';

                $rows[] = [
                    $sale->reference,
                    $sale->sold_at->format('d/m/Y'),
                    $sale->client?->name ?? 'Venta al público',
                    $sale->product->name,
                    (float) $sale->quantity,
                    round((float) $sale->unit_price, 2),
                    round((float) $sale->unit_cost, 2),
                    round((float) $sale->total, 2),
                    $profit,
                    ['text' => $statusText, 'tone' => $sale->status === 'paid' ? 'green' : 'amber'],
                ];
            }
        });

        return [
            'slug' => 'ventas',
            'sheet' => 'Ventas',
            'title' => 'REPORTE DE VENTAS Y FINANZAS',
            'columns' => [
                ['header' => 'Referencia', 'type' => 'center', 'total' => 'label', 'minWidth' => 15],
                ['header' => 'Fecha', 'type' => 'center', 'total' => 'count', 'minWidth' => 13],
                ['header' => 'Cliente', 'type' => 'text', 'minWidth' => 24],
                ['header' => 'Producto', 'type' => 'text', 'minWidth' => 28],
                ['header' => 'Cantidad', 'type' => 'number', 'total' => 'sum', 'minWidth' => 11],
                ['header' => 'Precio Unit. (S/)', 'type' => 'currency', 'minWidth' => 16],
                ['header' => 'Costo Unit. (S/)', 'type' => 'currency', 'minWidth' => 16],
                ['header' => 'Total Venta (S/)', 'type' => 'currency', 'total' => 'sum', 'minWidth' => 17],
                ['header' => 'Utilidad Bruta (S/)', 'type' => 'currency', 'total' => 'sum', 'minWidth' => 18],
                ['header' => 'Estado', 'type' => 'status', 'minWidth' => 14],
            ],
            'rows' => $rows,
        ];
    }

    private function buildClientsDataset(): array
    {
        $rows = [];
        Client::query()->withSum(['sales as total_spent' => fn ($q) => $q->where('status', 'paid')], 'total')
            ->orderBy('name')
            ->chunk(500, function ($clients) use (&$rows): void {
                foreach ($clients as $client) {
                    $tipo = $client->client_type === 'business' ? 'Empresa' : 'Persona';
                    $doc = $client->document_number
                        ? strtoupper((string) ($client->document_type ?: 'DOC')).': '.$client->document_number
                        : '—';
                    $ubicacion = collect([$client->district, $client->city])->filter()->implode(', ') ?: '—';
                    $estado = match ($client->status) {
                        'active' => ['text' => 'Activo', 'tone' => 'green'],
                        'follow-up' => ['text' => 'En seguimiento', 'tone' => 'amber'],
                        default => ['text' => 'Inactivo', 'tone' => 'red'],
                    };

                    $rows[] = [
                        $client->name,
                        $tipo,
                        $doc,
                        $client->phone,
                        $client->email ?: '—',
                        $ubicacion,
                        $estado,
                        round((float) ($client->total_spent ?? 0), 2),
                    ];
                }
            });

        return [
            'slug' => 'clientes',
            'sheet' => 'Clientes',
            'title' => 'CARTERA DE CLIENTES (CRM)',
            'columns' => [
                ['header' => 'Nombre / Razón Social', 'type' => 'text', 'total' => 'label', 'minWidth' => 28],
                ['header' => 'Tipo', 'type' => 'center', 'minWidth' => 12],
                ['header' => 'Documento', 'type' => 'center', 'total' => 'count', 'minWidth' => 18],
                ['header' => 'WhatsApp / Teléfono', 'type' => 'center', 'minWidth' => 18],
                ['header' => 'Correo Electrónico', 'type' => 'text', 'minWidth' => 26],
                ['header' => 'Ubicación', 'type' => 'text', 'minWidth' => 20],
                ['header' => 'Estado', 'type' => 'status', 'minWidth' => 16],
                ['header' => 'Total Comprado (S/)', 'type' => 'currency', 'total' => 'sum', 'minWidth' => 19],
            ],
            'rows' => $rows,
        ];
    }

    private function buildProductsDataset(): array
    {
        $rows = [];
        Product::query()->with('categoryRelation')
            ->withSum(['sales as units_sold' => fn ($q) => $q->where('status', 'paid')], 'quantity')
            ->orderBy('name')
            ->chunk(500, function ($products) use (&$rows): void {
                foreach ($products as $product) {
                    $costTotal = (float) $product->cost + (float) $product->unit_expense;
                    $price = (float) $product->selling_price;
                    $margin = $price > 0 ? round((($price - $costTotal) / $price) * 100, 1) : 0.0;
                    $stock = (float) $product->stock;
                    $min = (float) $product->low_stock_at;

                    $stockBadge = $stock <= 0
                        ? ['text' => 'Agotado', 'tone' => 'red']
                        : ($stock <= $min ? ['text' => 'Stock bajo', 'tone' => 'amber'] : ['text' => 'Normal', 'tone' => 'green']);

                    $estadoActivo = $product->active
                        ? ['text' => 'Activo', 'tone' => 'green']
                        : ['text' => 'Inactivo', 'tone' => 'red'];

                    $rows[] = [
                        $product->name,
                        $product->sku ?: '—',
                        $product->categoryRelation?->name ?: ($product->category ?: 'General'),
                        round((float) $product->cost, 2),
                        round((float) $product->unit_expense, 2),
                        round($price, 2),
                        $margin,
                        $stock,
                        $min,
                        round((float) ($product->units_sold ?? 0), 2),
                        $stockBadge,
                        $estadoActivo,
                    ];
                }
            });

        return [
            'slug' => 'productos',
            'sheet' => 'Productos',
            'title' => 'CATÁLOGO GENERAL DE PRODUCTOS',
            'columns' => [
                ['header' => 'Producto', 'type' => 'text', 'total' => 'label', 'minWidth' => 30],
                ['header' => 'SKU', 'type' => 'center', 'total' => 'count', 'minWidth' => 12],
                ['header' => 'Categoría', 'type' => 'text', 'minWidth' => 18],
                ['header' => 'Costo Compra (S/)', 'type' => 'currency', 'minWidth' => 16],
                ['header' => 'Gasto Unit. (S/)', 'type' => 'currency', 'minWidth' => 15],
                ['header' => 'Precio Venta (S/)', 'type' => 'currency', 'minWidth' => 16],
                ['header' => 'Margen (%)', 'type' => 'percent', 'minWidth' => 12],
                ['header' => 'Stock', 'type' => 'number', 'total' => 'sum', 'minWidth' => 10],
                ['header' => 'Mínimo', 'type' => 'number', 'minWidth' => 10],
                ['header' => 'Vendidos', 'type' => 'number', 'total' => 'sum', 'minWidth' => 11],
                ['header' => 'Nivel Stock', 'type' => 'status', 'minWidth' => 14],
                ['header' => 'Estado', 'type' => 'status', 'minWidth' => 12],
            ],
            'rows' => $rows,
        ];
    }

    private function buildInventoryDataset(): array
    {
        $rows = [];
        Product::query()->with('categoryRelation')->orderBy('stock')->orderBy('name')
            ->chunk(500, function ($products) use (&$rows): void {
                foreach ($products as $product) {
                    $stock = (float) $product->stock;
                    $min = (float) $product->low_stock_at;
                    $costVal = round($stock * (float) $product->cost, 2);
                    $saleVal = round($stock * (float) $product->selling_price, 2);

                    $nivel = $stock <= 0
                        ? ['text' => 'Agotado', 'tone' => 'red']
                        : ($stock <= $min ? ['text' => 'Stock bajo', 'tone' => 'amber'] : ['text' => 'Normal', 'tone' => 'green']);

                    $rows[] = [
                        $product->name,
                        $product->sku ?: '—',
                        $product->categoryRelation?->name ?: ($product->category ?: 'General'),
                        $product->unit ?: 'unidad',
                        $stock,
                        $min,
                        round((float) $product->cost, 2),
                        $costVal,
                        $saleVal,
                        $nivel,
                    ];
                }
            });

        return [
            'slug' => 'inventario',
            'sheet' => 'Inventario',
            'title' => 'CONTROL DE EXISTENCIAS Y VALORIZACIÓN',
            'columns' => [
                ['header' => 'Producto', 'type' => 'text', 'total' => 'label', 'minWidth' => 30],
                ['header' => 'SKU', 'type' => 'center', 'total' => 'count', 'minWidth' => 12],
                ['header' => 'Categoría', 'type' => 'text', 'minWidth' => 18],
                ['header' => 'Unidad', 'type' => 'center', 'minWidth' => 11],
                ['header' => 'Stock Actual', 'type' => 'number', 'total' => 'sum', 'minWidth' => 13],
                ['header' => 'Stock Mín.', 'type' => 'number', 'minWidth' => 11],
                ['header' => 'Costo Unit. (S/)', 'type' => 'currency', 'minWidth' => 15],
                ['header' => 'Valor Costo (S/)', 'type' => 'currency', 'total' => 'sum', 'minWidth' => 16],
                ['header' => 'Valor Venta (S/)', 'type' => 'currency', 'total' => 'sum', 'minWidth' => 16],
                ['header' => 'Estado Stock', 'type' => 'status', 'minWidth' => 14],
            ],
            'rows' => $rows,
        ];
    }

    private function buildCategoriesDataset(): array
    {
        $rows = [];
        Category::query()->withCount('products')->orderBy('name')->get()->each(function (Category $cat) use (&$rows): void {
            $rows[] = [
                $cat->name,
                $cat->slug,
                $cat->description ?: '—',
                ucfirst((string) $cat->color),
                (int) $cat->products_count,
                $cat->active ? ['text' => 'Activa', 'tone' => 'green'] : ['text' => 'Inactiva', 'tone' => 'red'],
            ];
        });

        return [
            'slug' => 'categorias',
            'sheet' => 'Categorías',
            'title' => 'CATEGORÍAS DEL CATÁLOGO',
            'columns' => [
                ['header' => 'Categoría', 'type' => 'text', 'total' => 'label', 'minWidth' => 24],
                ['header' => 'Slug', 'type' => 'center', 'total' => 'count', 'minWidth' => 22],
                ['header' => 'Descripción', 'type' => 'text', 'minWidth' => 38, 'maxWidth' => 52],
                ['header' => 'Etiqueta Color', 'type' => 'center', 'minWidth' => 15],
                ['header' => 'Productos', 'type' => 'number', 'total' => 'sum', 'minWidth' => 12],
                ['header' => 'Estado', 'type' => 'status', 'minWidth' => 12],
            ],
            'rows' => $rows,
        ];
    }

    private function buildSuppliersDataset(): array
    {
        $rows = [];
        Supplier::query()->withCount('purchases')->withSum('purchases', 'total')->orderBy('name')
            ->chunk(250, function ($suppliers) use (&$rows): void {
                foreach ($suppliers as $supplier) {
                    $statusLabel = Supplier::STATUSES[$supplier->status ?? 'active'] ?? 'Activo';
                    $tone = match ($supplier->status) {
                        'paused', 'follow-up' => 'amber',
                        'inactive' => 'red',
                        default => 'green',
                    };

                    $rows[] = [
                        $supplier->name,
                        $supplier->tax_id ?: '—',
                        $supplier->contact_name ?: '—',
                        $supplier->phone,
                        $supplier->email ?: '—',
                        $supplier->specialty ?: 'General',
                        Supplier::PAYMENT_TERMS[$supplier->payment_terms ?? 'contado'] ?? ($supplier->payment_terms ?: 'Contado'),
                        (int) $supplier->purchases_count,
                        round((float) ($supplier->purchases_sum_total ?? 0), 2),
                        ['text' => $statusLabel, 'tone' => $tone],
                    ];
                }
            });

        return [
            'slug' => 'proveedores',
            'sheet' => 'Proveedores',
            'title' => 'CARTERA DE PROVEEDORES Y COMPRAS',
            'columns' => [
                ['header' => 'Proveedor', 'type' => 'text', 'total' => 'label', 'minWidth' => 26],
                ['header' => 'RUC / ID Fiscal', 'type' => 'center', 'total' => 'count', 'minWidth' => 15],
                ['header' => 'Contacto', 'type' => 'text', 'minWidth' => 20],
                ['header' => 'WhatsApp / Teléfono', 'type' => 'center', 'minWidth' => 18],
                ['header' => 'Correo', 'type' => 'text', 'minWidth' => 24],
                ['header' => 'Especialidad', 'type' => 'text', 'minWidth' => 22],
                ['header' => 'Condición Pago', 'type' => 'center', 'minWidth' => 16],
                ['header' => 'Órdenes', 'type' => 'number', 'total' => 'sum', 'minWidth' => 11],
                ['header' => 'Total Comprado (S/)', 'type' => 'currency', 'total' => 'sum', 'minWidth' => 19],
                ['header' => 'Estado', 'type' => 'status', 'minWidth' => 13],
            ],
            'rows' => $rows,
        ];
    }

    private function buildContactsDataset(): array
    {
        $rows = [];
        ContactSubmission::query()->latest()->chunk(500, function ($contacts) use (&$rows): void {
            foreach ($contacts as $contact) {
                $isNew = $contact->status === 'new';
                $rows[] = [
                    $contact->created_at?->format('d/m/Y H:i') ?? '—',
                    $contact->name,
                    $contact->phone,
                    $contact->email ?: '—',
                    $contact->message,
                    ['text' => $isNew ? 'Nueva' : 'Leída', 'tone' => $isNew ? 'amber' : 'green'],
                ];
            }
        });

        return [
            'slug' => 'consultas-web',
            'sheet' => 'Consultas Web',
            'title' => 'BANDEJA DE CONSULTAS DEL SITIO PÚBLICO',
            'columns' => [
                ['header' => 'Fecha Recepción', 'type' => 'center', 'total' => 'label', 'minWidth' => 18],
                ['header' => 'Remitente', 'type' => 'text', 'total' => 'count', 'minWidth' => 24],
                ['header' => 'WhatsApp', 'type' => 'center', 'minWidth' => 17],
                ['header' => 'Correo', 'type' => 'text', 'minWidth' => 24],
                ['header' => 'Mensaje', 'type' => 'text', 'minWidth' => 42, 'maxWidth' => 58],
                ['header' => 'Estado', 'type' => 'status', 'minWidth' => 12],
            ],
            'rows' => $rows,
        ];
    }

    private function buildUsersDataset(): array
    {
        $rows = [];
        User::query()->with('role')->orderBy('name')->get()->each(function (User $user) use (&$rows): void {
            $active = $user->isActive();
            $rows[] = [
                $user->name,
                $user->email,
                $user->phone ?: '—',
                $user->job_title ?: '—',
                $user->role?->name ?? 'Sin rol',
                $active ? ['text' => 'Activo', 'tone' => 'green'] : ['text' => 'Suspendido', 'tone' => 'red'],
                $user->last_login_at?->format('d/m/Y H:i') ?? 'Nunca',
            ];
        });

        return [
            'slug' => 'usuarios',
            'sheet' => 'Usuarios',
            'title' => 'USUARIOS Y ACCESOS DEL EQUIPO',
            'columns' => [
                ['header' => 'Nombre Completo', 'type' => 'text', 'total' => 'label', 'minWidth' => 24],
                ['header' => 'Correo Electrónico', 'type' => 'text', 'total' => 'count', 'minWidth' => 26],
                ['header' => 'Teléfono', 'type' => 'center', 'minWidth' => 17],
                ['header' => 'Cargo / Puesto', 'type' => 'text', 'minWidth' => 24],
                ['header' => 'Rol RBAC', 'type' => 'center', 'minWidth' => 20],
                ['header' => 'Estado', 'type' => 'status', 'minWidth' => 14],
                ['header' => 'Último Acceso', 'type' => 'center', 'minWidth' => 18],
            ],
            'rows' => $rows,
        ];
    }

    private function buildRolesDataset(): array
    {
        Role::syncSystemCatalog();

        $rows = [];
        Role::query()->with('permissions:id,key')->withCount(['users', 'permissions'])
            ->orderByDesc('is_super_admin')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get()
            ->each(function (Role $role) use (&$rows): void {
                $tipo = $role->is_super_admin
                    ? ['text' => 'Super Admin', 'tone' => 'green']
                    : ($role->is_system ? ['text' => 'Plantilla Base', 'tone' => 'amber'] : ['text' => 'Personalizado', 'tone' => 'green']);

                $permList = $role->is_super_admin
                    ? 'Acceso total (* todos los permisos)'
                    : ($role->permissions->pluck('key')->implode(', ') ?: 'Sin permisos');

                $rows[] = [
                    $role->name,
                    $role->slug,
                    $role->description ?: '—',
                    $tipo,
                    (int) $role->users_count,
                    $role->is_super_admin ? count(Permission::CATALOG) : (int) $role->permissions_count,
                    $permList,
                ];
            });

        return [
            'slug' => 'roles-rbac',
            'sheet' => 'Roles RBAC',
            'title' => 'MATRIZ DE ROLES Y PERMISOS (RBAC)',
            'columns' => [
                ['header' => 'Rol', 'type' => 'text', 'total' => 'label', 'minWidth' => 22],
                ['header' => 'Slug', 'type' => 'center', 'total' => 'count', 'minWidth' => 16],
                ['header' => 'Descripción', 'type' => 'text', 'minWidth' => 34, 'maxWidth' => 48],
                ['header' => 'Tipo', 'type' => 'status', 'minWidth' => 16],
                ['header' => 'Usuarios', 'type' => 'number', 'total' => 'sum', 'minWidth' => 11],
                ['header' => 'Permisos', 'type' => 'number', 'minWidth' => 11],
                ['header' => 'Claves de Permiso', 'type' => 'text', 'minWidth' => 36, 'maxWidth' => 56],
            ],
            'rows' => $rows,
        ];
    }
}

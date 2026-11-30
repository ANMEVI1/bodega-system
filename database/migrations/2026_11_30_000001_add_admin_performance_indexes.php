<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexSafely('products', ['active', 'name'], 'idx_products_active_name');
        $this->addIndexSafely('products', ['active', 'stock'], 'idx_products_active_stock');
        $this->addIndexSafely('sales', ['status', 'sold_at'], 'idx_sales_status_sold_at');
        $this->addIndexSafely('contact_submissions', ['status', 'created_at'], 'idx_contacts_status_created');
        $this->addIndexSafely('supplier_purchases', ['purchased_at'], 'idx_supplier_purchases_date');
        $this->addIndexSafely('users', ['active', 'name'], 'idx_users_active_name');
    }

    public function down(): void
    {
        $this->dropIndexSafely('products', 'idx_products_active_name');
        $this->dropIndexSafely('products', 'idx_products_active_stock');
        $this->dropIndexSafely('sales', 'idx_sales_status_sold_at');
        $this->dropIndexSafely('contact_submissions', 'idx_contacts_status_created');
        $this->dropIndexSafely('supplier_purchases', 'idx_supplier_purchases_date');
        $this->dropIndexSafely('users', 'idx_users_active_name');
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexSafely(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        try {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName): void {
                $blueprint->index($columns, $indexName);
            });
        } catch (\Throwable) {
            // Index may already exist cleanly under MySQL or SQLite reloads
        }
    }

    private function dropIndexSafely(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        try {
            Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
                $blueprint->dropIndex($indexName);
            });
        } catch (\Throwable) {
            // Ignore when index does not exist
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'image_path')) {
                $table->string('image_path', 255)->nullable()->after('sku');
            }
        });

        $rows = DB::table('products')->select(['id', 'sku', 'image_path'])->get();
        foreach ($rows as $row) {
            if (! empty($row->image_path) || empty($row->sku)) {
                continue;
            }
            $slug = strtolower(preg_replace('/[^A-Za-z0-9\-]+/', '', (string) $row->sku));
            if ($slug !== '') {
                DB::table('products')
                    ->where('id', $row->id)
                    ->update(['image_path' => 'images/products/'.$slug.'.jpg']);
            }
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (Schema::hasColumn('products', 'image_path')) {
                $table->dropColumn('image_path');
            }
        });
    }
};

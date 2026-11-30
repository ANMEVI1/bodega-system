<?php

use App\Models\SiteSection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_sections', function (Blueprint $table): void {
            if (! Schema::hasColumn('site_sections', 'eyebrow')) {
                $table->string('eyebrow', 120)->nullable()->after('section');
            }
            if (! Schema::hasColumn('site_sections', 'subtitle')) {
                $table->string('subtitle', 255)->nullable()->after('title');
            }
            if (! Schema::hasColumn('site_sections', 'secondary_cta_label')) {
                $table->string('secondary_cta_label', 80)->nullable()->after('cta_url');
            }
            if (! Schema::hasColumn('site_sections', 'secondary_cta_url')) {
                $table->string('secondary_cta_url', 255)->nullable()->after('secondary_cta_label');
            }
        });

        foreach (SiteSection::DEFAULTS as $sectionKey => $defaults) {
            $row = DB::table('site_sections')->where('section', $sectionKey)->first();
            if (! $row) {
                continue;
            }

            $updates = [];
            foreach (['eyebrow', 'subtitle', 'secondary_cta_label', 'secondary_cta_url'] as $field) {
                if (($row->{$field} ?? null) === null && ($defaults[$field] ?? null) !== null) {
                    $updates[$field] = $defaults[$field];
                }
            }

            if ($updates !== []) {
                DB::table('site_sections')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        Schema::table('site_sections', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('site_sections', 'eyebrow') ? 'eyebrow' : null,
                Schema::hasColumn('site_sections', 'subtitle') ? 'subtitle' : null,
                Schema::hasColumn('site_sections', 'secondary_cta_label') ? 'secondary_cta_label' : null,
                Schema::hasColumn('site_sections', 'secondary_cta_url') ? 'secondary_cta_url' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

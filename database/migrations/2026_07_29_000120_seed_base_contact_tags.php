<?php

use App\Models\ContactTag;
use App\Models\ContactTagCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('contact_tags', 'last_used_at')) {
            Schema::table('contact_tags', function (Blueprint $table) {
                $table->date('last_used_at')->nullable()->after('color');
            });
        }

        DB::table('contact_tag_categories')
            ->where('name', 'SDR TRASNFORMACION')
            ->update(['name' => 'SDR TRANSFORMACION', 'updated_at' => now()]);

        $now = now();

        DB::table('contact_tag_categories')->upsert(
            array_map(function (array $category) use ($now) {
                return array_merge($category, [
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }, ContactTagCategory::BASE_CATEGORIES),
            ['name'],
            ['sort_order', 'is_active', 'updated_at']
        );

        $categoryIds = DB::table('contact_tag_categories')
            ->pluck('id', 'name')
            ->all();

        DB::table('contact_tags')->upsert(
            array_map(function (array $tag) use ($categoryIds, $now) {
                return [
                    'contact_tag_category_id' => $categoryIds[$tag['category']] ?? null,
                    'name' => $tag['name'],
                    'color' => $tag['color'],
                    'last_used_at' => $tag['last_used_at'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }, ContactTag::BASE_TAGS),
            ['name'],
            ['contact_tag_category_id', 'color', 'last_used_at', 'is_active', 'updated_at']
        );
    }

    public function down(): void
    {
        DB::table('contact_tags')
            ->whereIn('name', array_column(ContactTag::BASE_TAGS, 'name'))
            ->delete();
    }
};

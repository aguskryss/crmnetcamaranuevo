<?php

use App\Models\ContactTagCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

        if (! Schema::hasColumn('contact_tags', 'contact_tag_category_id')) {
            Schema::table('contact_tags', function (Blueprint $table) {
                $table->foreignId('contact_tag_category_id')
                    ->nullable()
                    ->after('id')
                    ->constrained()
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('contact_tags', 'contact_tag_category_id')) {
            Schema::table('contact_tags', function (Blueprint $table) {
                $table->dropConstrainedForeignId('contact_tag_category_id');
            });
        }
    }
};

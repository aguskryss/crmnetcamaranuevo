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
        Schema::create('contact_tag_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('contact_tag_categories')->insert(array_map(function (array $category) use ($now) {
            return array_merge($category, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, ContactTagCategory::BASE_CATEGORIES));
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_tag_categories');
    }
};

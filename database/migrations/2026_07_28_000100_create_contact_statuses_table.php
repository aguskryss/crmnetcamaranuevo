<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('category')->nullable()->index();
            $table->unsignedTinyInteger('sale_probability')->default(0);
            $table->string('color', 20)->default('#0f766e');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('contact_statuses')->insert(array_map(function (array $status) use ($now) {
            return array_merge($status, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, \App\Models\ContactStatus::BASE_STATUSES));
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_statuses');
    }
};

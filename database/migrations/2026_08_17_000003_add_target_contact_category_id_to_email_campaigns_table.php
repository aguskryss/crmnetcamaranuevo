<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_MAP = [
        'integrador' => 'Integrador',
        'mayorista' => 'Mayorista',
        'cliente_final' => 'Cliente final',
    ];

    public function up(): void
    {
        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->foreignId('target_contact_category_id')->nullable()->after('target_category')->constrained('contact_categories')->nullOnDelete();
        });

        $categoryIds = DB::table('contact_categories')->pluck('id', 'name');

        foreach (self::LEGACY_MAP as $legacyValue => $categoryName) {
            $categoryId = $categoryIds[$categoryName] ?? null;

            if ($categoryId) {
                DB::table('email_campaigns')->where('target_category', $legacyValue)->update(['target_contact_category_id' => $categoryId]);
            }
        }

        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->dropColumn('target_category');
        });
    }

    public function down(): void
    {
        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->string('target_category')->nullable()->after('subject');
        });

        $categoryNames = DB::table('contact_categories')->pluck('name', 'id')->all();

        foreach (self::LEGACY_MAP as $legacyValue => $categoryName) {
            $categoryId = array_search($categoryName, $categoryNames, true);

            if ($categoryId !== false) {
                DB::table('email_campaigns')->where('target_contact_category_id', $categoryId)->update(['target_category' => $legacyValue]);
            }
        }

        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_contact_category_id');
        });
    }
};

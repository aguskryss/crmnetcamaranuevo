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
        Schema::table('contacts', function (Blueprint $table) {
            $table->foreignId('contact_category_id')->nullable()->after('category')->constrained()->nullOnDelete();
        });

        $categoryIds = DB::table('contact_categories')->pluck('id', 'name');

        foreach (self::LEGACY_MAP as $legacyValue => $categoryName) {
            $categoryId = $categoryIds[$categoryName] ?? null;

            if ($categoryId) {
                DB::table('contacts')->where('category', $legacyValue)->update(['contact_category_id' => $categoryId]);
            }
        }

        // Cualquier valor de 'category' que no matchee un valor legado conocido queda sin
        // categoria asignada tras el borrado de la columna; se cae en "Cliente final" para
        // no perder el contacto de los listados filtrados por categoria.
        $fallbackId = $categoryIds['Cliente final'] ?? null;
        if ($fallbackId) {
            DB::table('contacts')->whereNull('contact_category_id')->update(['contact_category_id' => $fallbackId]);
        }

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('category')->nullable()->after('id');
        });

        $categoryNames = DB::table('contact_categories')->pluck('name', 'id')->all();

        foreach (self::LEGACY_MAP as $legacyValue => $categoryName) {
            $categoryId = array_search($categoryName, $categoryNames, true);

            if ($categoryId !== false) {
                DB::table('contacts')->where('contact_category_id', $categoryId)->update(['category' => $legacyValue]);
            }
        }

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contact_category_id');
        });
    }
};

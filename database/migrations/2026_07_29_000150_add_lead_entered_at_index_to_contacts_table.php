<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('contacts', 'lead_entered_at')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->index('lead_entered_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('contacts', 'lead_entered_at')) {
            Schema::table('contacts', function (Blueprint $table) {
                $table->dropIndex(['lead_entered_at']);
            });
        }
    }
};

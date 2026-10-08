<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_activities', function (Blueprint $table) {
            $table->foreignId('prospect_contact_id')->nullable()->after('quote_id')->constrained()->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->after('prospect_contact_id')->constrained('users')->nullOnDelete();
            $table->boolean('is_important')->default(false)->after('activity_at');
        });
    }

    public function down(): void
    {
        Schema::table('contact_activities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prospect_contact_id');
            $table->dropConstrainedForeignId('assigned_user_id');
            $table->dropColumn('is_important');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_events', function (Blueprint $table) {
            $table->foreignId('individual_email_id')->nullable()->after('email_campaign_recipient_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('email_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('individual_email_id');
        });
    }
};

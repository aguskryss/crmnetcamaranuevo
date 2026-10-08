<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->foreignId('target_contact_status_id')->nullable()->after('target_country')->constrained('contact_statuses')->nullOnDelete();
            $table->foreignId('target_acquisition_channel_id')->nullable()->after('target_contact_status_id')->constrained('acquisition_channels')->nullOnDelete();
            $table->json('target_tag_ids')->nullable()->after('target_acquisition_channel_id');
        });
    }

    public function down(): void
    {
        Schema::table('email_campaigns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_contact_status_id');
            $table->dropConstrainedForeignId('target_acquisition_channel_id');
            $table->dropColumn('target_tag_ids');
        });
    }
};

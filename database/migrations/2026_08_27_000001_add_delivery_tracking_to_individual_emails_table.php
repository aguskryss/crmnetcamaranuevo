<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('individual_emails', function (Blueprint $table) {
            $table->unsignedInteger('delivered_count')->default(0)->after('click_count');
            $table->unsignedInteger('bounce_count')->default(0)->after('delivered_count');
            $table->unsignedInteger('complaint_count')->default(0)->after('bounce_count');
            $table->timestamp('delivered_at')->nullable()->after('last_clicked_at');
            $table->timestamp('bounced_at')->nullable()->after('delivered_at');
            $table->timestamp('complained_at')->nullable()->after('bounced_at');
            $table->string('last_event')->nullable()->after('complained_at');
        });
    }

    public function down(): void
    {
        Schema::table('individual_emails', function (Blueprint $table) {
            $table->dropColumn([
                'delivered_count',
                'bounce_count',
                'complaint_count',
                'delivered_at',
                'bounced_at',
                'complained_at',
                'last_event',
            ]);
        });
    }
};

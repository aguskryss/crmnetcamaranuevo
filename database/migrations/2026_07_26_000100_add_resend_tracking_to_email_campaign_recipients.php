<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_campaign_recipients', function (Blueprint $table) {
            $table->unsignedInteger('delivered_count')->default(0)->after('status');
            $table->unsignedInteger('open_count')->default(0)->after('delivered_count');
            $table->unsignedInteger('click_count')->default(0)->after('open_count');
            $table->unsignedInteger('bounce_count')->default(0)->after('click_count');
            $table->unsignedInteger('complaint_count')->default(0)->after('bounce_count');
            $table->timestamp('delivered_at')->nullable()->after('sent_at');
            $table->timestamp('first_opened_at')->nullable()->after('delivered_at');
            $table->timestamp('last_opened_at')->nullable()->after('first_opened_at');
            $table->timestamp('first_clicked_at')->nullable()->after('last_opened_at');
            $table->timestamp('last_clicked_at')->nullable()->after('first_clicked_at');
            $table->timestamp('bounced_at')->nullable()->after('last_clicked_at');
            $table->timestamp('complained_at')->nullable()->after('bounced_at');
            $table->string('last_event')->nullable()->after('complained_at');
        });
    }

    public function down(): void
    {
        Schema::table('email_campaign_recipients', function (Blueprint $table) {
            $table->dropColumn([
                'delivered_count',
                'open_count',
                'click_count',
                'bounce_count',
                'complaint_count',
                'delivered_at',
                'first_opened_at',
                'last_opened_at',
                'first_clicked_at',
                'last_clicked_at',
                'bounced_at',
                'complained_at',
                'last_event',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('individual_emails', function (Blueprint $table) {
            $table->string('tracking_token', 64)->nullable()->unique()->after('resend_id');
            $table->unsignedInteger('open_count')->default(0)->after('tracking_token');
            $table->unsignedInteger('click_count')->default(0)->after('open_count');
            $table->timestamp('first_opened_at')->nullable()->after('click_count');
            $table->timestamp('last_opened_at')->nullable()->after('first_opened_at');
            $table->timestamp('first_clicked_at')->nullable()->after('last_opened_at');
            $table->timestamp('last_clicked_at')->nullable()->after('first_clicked_at');
        });
    }

    public function down(): void
    {
        Schema::table('individual_emails', function (Blueprint $table) {
            $table->dropColumn([
                'tracking_token',
                'open_count',
                'click_count',
                'first_opened_at',
                'last_opened_at',
                'first_clicked_at',
                'last_clicked_at',
            ]);
        });
    }
};

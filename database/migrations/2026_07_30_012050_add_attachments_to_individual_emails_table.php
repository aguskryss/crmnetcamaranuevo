<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('individual_emails', function (Blueprint $table) {
            $table->json('attachments')->nullable()->after('html_body');
        });
    }

    public function down(): void
    {
        Schema::table('individual_emails', function (Blueprint $table) {
            $table->dropColumn('attachments');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('from_name')->default('Netcamara');
            $table->string('from_email');
            $table->string('subject');
            $table->longText('html_body');
            $table->text('text_body')->nullable();
            $table->string('target_category')->nullable();
            $table->string('target_country')->nullable();
            $table->string('status')->default('draft')->index();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaigns');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('email_campaign_recipient_id')->nullable()->constrained()->nullOnDelete();
            $table->string('svix_id')->nullable()->unique();
            $table->string('event_type')->index();
            $table->string('resend_email_id')->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->string('subject')->nullable();
            $table->string('url')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('ip')->nullable();
            $table->json('tags')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('event_created_at')->nullable()->index();
            $table->timestamp('webhook_received_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_events');
    }
};

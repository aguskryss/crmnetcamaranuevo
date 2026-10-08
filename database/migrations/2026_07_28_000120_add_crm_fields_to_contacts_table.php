<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->nullable()->after('email');
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('category')->constrained()->nullOnDelete();
            $table->foreignId('contact_status_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->foreignId('acquisition_channel_id')->nullable()->after('contact_status_id')->constrained()->nullOnDelete();
            $table->string('last_name')->nullable()->after('name');
            $table->string('email_2')->nullable()->after('email');
            $table->string('phone_2')->nullable()->after('phone');
            $table->string('address')->nullable()->after('source');
            $table->string('type')->nullable()->after('address');
            $table->string('url')->nullable()->after('type');
            $table->string('vertical')->nullable()->after('url');
            $table->text('message')->nullable()->after('vertical');
            $table->date('support_end_date_1')->nullable()->after('message');
            $table->date('support_end_date_2')->nullable()->after('support_end_date_1');
            $table->date('support_end_date_3')->nullable()->after('support_end_date_2');
            $table->string('distribution_final_clients')->nullable()->after('support_end_date_3');
            $table->string('tags')->nullable()->after('distribution_final_clients');
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('contact_status_id');
            $table->dropConstrainedForeignId('acquisition_channel_id');
            $table->dropColumn([
                'last_name',
                'email_2',
                'phone_2',
                'address',
                'type',
                'url',
                'vertical',
                'message',
                'support_end_date_1',
                'support_end_date_2',
                'support_end_date_3',
                'distribution_final_clients',
                'tags',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};

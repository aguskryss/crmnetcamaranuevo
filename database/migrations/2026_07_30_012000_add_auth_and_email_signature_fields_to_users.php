<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_signature_path')->nullable()->after('is_active');
            $table->boolean('email_signature_enabled')->default(true)->after('email_signature_path');
        });

        $admin = User::where('email', 'admin@netcamara.local')->first();
        if (! $admin) {
            User::create([
                'name' => 'Administrador',
                'email' => 'admin@netcamara.local',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'is_active' => true,
            ]);
        }

        User::query()->whereNull('role')->oldest('id')->limit(1)->update(['role' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['email_signature_path', 'email_signature_enabled']);
        });
    }
};

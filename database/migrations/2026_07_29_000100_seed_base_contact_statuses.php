<?php

use App\Models\ContactStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('contact_statuses')->upsert(
            array_map(function (array $status) use ($now) {
                return array_merge($status, [
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }, ContactStatus::BASE_STATUSES),
            ['name'],
            ['category', 'sale_probability', 'color', 'sort_order', 'is_active', 'updated_at']
        );
    }

    public function down(): void
    {
        DB::table('contact_statuses')
            ->whereIn('name', array_column(ContactStatus::BASE_STATUSES, 'name'))
            ->delete();
    }
};

<?php

use App\Models\AcquisitionChannel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('acquisition_channels')->upsert(
            array_map(fn (string $name) => [
                'name' => $name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ], AcquisitionChannel::BASE_CHANNELS),
            ['name'],
            ['is_active', 'updated_at']
        );
    }

    public function down(): void
    {
        DB::table('acquisition_channels')
            ->whereIn('name', AcquisitionChannel::BASE_CHANNELS)
            ->delete();
    }
};

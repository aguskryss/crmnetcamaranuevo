<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('contacts', 'quality')) {
            DB::table('contacts')->where('quality', '>', 3)->update(['quality' => 3]);
        }
    }

    public function down(): void
    {
        //
    }
};

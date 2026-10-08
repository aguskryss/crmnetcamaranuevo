<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prospect_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['contact_id', 'is_primary']);
        });

        $now = now();
        $rows = DB::table('contacts')->get([
            'id',
            'name',
            'last_name',
            'email',
            'email_2',
            'phone',
            'phone_2',
            'created_at',
            'updated_at',
        ]);

        foreach ($rows->chunk(500) as $chunk) {
            $insert = [];

            foreach ($chunk as $contact) {
                $createdAt = $contact->created_at ?: $now;
                $updatedAt = $contact->updated_at ?: $now;

                if ($contact->name || $contact->last_name || $contact->email || $contact->phone) {
                    $insert[] = [
                        'contact_id' => $contact->id,
                        'name' => $contact->name,
                        'last_name' => $contact->last_name,
                        'email' => $contact->email,
                        'phone' => $contact->phone,
                        'is_primary' => true,
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ];
                }

                if ($contact->email_2 || $contact->phone_2) {
                    $insert[] = [
                        'contact_id' => $contact->id,
                        'name' => null,
                        'last_name' => null,
                        'email' => $contact->email_2,
                        'phone' => $contact->phone_2,
                        'is_primary' => false,
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ];
                }
            }

            if ($insert !== []) {
                DB::table('prospect_contacts')->insert($insert);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prospect_contacts');
    }
};

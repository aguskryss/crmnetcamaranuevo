<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('contacts', 'external_prospect_id')) {
                $table->string('external_prospect_id')->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('contacts', 'lead_entered_at')) {
                $table->timestamp('lead_entered_at')->nullable()->after('last_contacted_at');
            }
            if (! Schema::hasColumn('contacts', 'landing_page')) {
                $table->string('landing_page')->nullable()->after('source');
            }
            if (! Schema::hasColumn('contacts', 'acquisition_method')) {
                $table->string('acquisition_method')->nullable()->after('landing_page');
            }
            if (! Schema::hasColumn('contacts', 'state_age')) {
                $table->string('state_age')->nullable()->after('acquisition_method');
            }
            if (! Schema::hasColumn('contacts', 'quality')) {
                $table->unsignedTinyInteger('quality')->nullable()->after('state_age');
            }
            if (! Schema::hasColumn('contacts', 'utm_campaign')) {
                $table->string('utm_campaign')->nullable()->after('quality');
            }
            if (! Schema::hasColumn('contacts', 'utm_medium')) {
                $table->string('utm_medium')->nullable()->after('utm_campaign');
            }
            if (! Schema::hasColumn('contacts', 'utm_source')) {
                $table->string('utm_source')->nullable()->after('utm_medium');
            }
            if (! Schema::hasColumn('contacts', 'utm_content')) {
                $table->string('utm_content')->nullable()->after('utm_source');
            }
            if (! Schema::hasColumn('contacts', 'utm_keywords')) {
                $table->string('utm_keywords')->nullable()->after('utm_content');
            }
            if (! Schema::hasColumn('contacts', 'other_fields')) {
                $table->text('other_fields')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'external_prospect_id')) {
                $table->dropUnique('contacts_external_prospect_id_unique');
            }

            foreach ([
                'external_prospect_id',
                'lead_entered_at',
                'landing_page',
                'acquisition_method',
                'state_age',
                'quality',
                'utm_campaign',
                'utm_medium',
                'utm_source',
                'utm_content',
                'utm_keywords',
                'other_fields',
            ] as $column) {
                if (Schema::hasColumn('contacts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

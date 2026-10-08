<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TRIGGER_NAME = 'contacts_assign_web_lead_receiver_before_insert';

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS '.self::TRIGGER_NAME);

        DB::unprepared("
            CREATE TRIGGER ".self::TRIGGER_NAME."
            BEFORE INSERT ON contacts
            FOR EACH ROW
            BEGIN
                IF NEW.user_id IS NULL
                    AND (
                        NEW.source = 'Web Netcamara'
                        OR NEW.acquisition_channel_id = (
                            SELECT id
                            FROM acquisition_channels
                            WHERE name = 'Web Netcamara'
                            LIMIT 1
                        )
                    )
                THEN
                    SET NEW.user_id = (
                        SELECT id
                        FROM users
                        WHERE receives_leads = 1
                            AND is_active = 1
                        ORDER BY id
                        LIMIT 1
                    );
                END IF;
            END
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS '.self::TRIGGER_NAME);
    }
};

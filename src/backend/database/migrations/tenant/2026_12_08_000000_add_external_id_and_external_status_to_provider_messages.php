<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Rows in these tables only exist for sends the provider accepted, so each one is
     * backfilled with the status its gateway records for an accepted send.
     *
     * @var array<string, string>
     */
    private const array ACCEPTED_STATUS_BY_TABLE = [
        'ego_sms_messages' => 'OK',
        'airtel_sms_messages' => 'ESME_ROK',
        'viber_messages' => 'ok',
    ];

    private const array TABLES_WITH_STATUS = [
        'africas_talking_messages',
        'textbee_messages',
    ];

    public function up(): void {
        $schema = Schema::connection('tenant');

        foreach (self::TABLES_WITH_STATUS as $tableName) {
            $schema->table($tableName, function (Blueprint $table) {
                $table->renameColumn('status', 'external_status');
            });
        }

        $schema->table('ego_sms_messages', function (Blueprint $table) {
            $table->renameColumn('follow_up_code', 'external_message_id');
        });

        $schema->table('viber_messages', function (Blueprint $table) {
            $table->string('external_message_id')->nullable()->after('id');
        });

        foreach (self::ACCEPTED_STATUS_BY_TABLE as $tableName => $acceptedStatus) {
            $schema->table($tableName, function (Blueprint $table) {
                $table->string('external_status')->nullable()->after('external_message_id');
            });

            DB::connection('tenant')->table($tableName)->update(['external_status' => $acceptedStatus]);

            $schema->table($tableName, function (Blueprint $table) {
                $table->string('external_status')->nullable(false)->change();
            });
        }
    }

    public function down(): void {
        $schema = Schema::connection('tenant');

        foreach (array_keys(self::ACCEPTED_STATUS_BY_TABLE) as $tableName) {
            $schema->table($tableName, function (Blueprint $table) {
                $table->dropColumn('external_status');
            });
        }

        $schema->table('viber_messages', function (Blueprint $table) {
            $table->dropColumn('external_message_id');
        });

        $schema->table('ego_sms_messages', function (Blueprint $table) {
            $table->renameColumn('external_message_id', 'follow_up_code');
        });

        foreach (self::TABLES_WITH_STATUS as $tableName) {
            $schema->table($tableName, function (Blueprint $table) {
                $table->renameColumn('external_status', 'status');
            });
        }
    }
};

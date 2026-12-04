<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const array GATEWAY_TABLES_WITH_EXTERNAL_ID = ['africas_talking_messages', 'textbee_messages', 'airtel_sms_messages'];

    private const array GATEWAY_TABLES_WITH_SMS_ID_INDEX = ['ego_sms_messages', 'airtel_sms_messages'];

    /** @var array<string, array{alias: string, slug: string}> */
    private const array GATEWAY_TABLES = [
        'africas_talking_messages' => ['alias' => 'africas_talking_message', 'slug' => 'africas_talking'],
        'textbee_messages' => ['alias' => 'textbee_message', 'slug' => 'textbee_sms_gateway'],
        'viber_messages' => ['alias' => 'viber_message', 'slug' => 'viber_messaging'],
        'ego_sms_messages' => ['alias' => 'ego_sms_message', 'slug' => 'ego_sms_gateway'],
        'airtel_sms_messages' => ['alias' => 'airtel_sms_message', 'slug' => 'airtel_sms_gateway'],
    ];

    public function up(): void {
        $schema = Schema::connection('tenant');

        foreach (self::GATEWAY_TABLES_WITH_EXTERNAL_ID as $table) {
            $schema->table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('message_id', 'external_message_id');
            });
        }

        $schema->rename('sms', 'messages');

        $schema->table('messages', function (Blueprint $table) {
            $table->renameColumn('sms_gateway_plugin_slug', 'messaging_plugin_slug');
            $table->nullableMorphs('provider_message');
        });

        // A resend creates another gateway row for the same message, so the latest row of the gateway that made the last accepted send is linked.
        foreach (self::GATEWAY_TABLES as $table => $gateway) {
            DB::connection('tenant')->update(
                "UPDATE messages SET provider_message_type = ?,
                    provider_message_id = (SELECT MAX(gateway_row.id) FROM {$table} gateway_row WHERE gateway_row.sms_id = messages.id)
                WHERE messaging_plugin_slug = ?
                    AND EXISTS (SELECT 1 FROM {$table} gateway_row WHERE gateway_row.sms_id = messages.id)",
                [$gateway['alias'], $gateway['slug']],
            );
        }

        foreach (array_keys(self::GATEWAY_TABLES) as $table) {
            $schema->table($table, function (Blueprint $blueprint) use ($table) {
                if (in_array($table, self::GATEWAY_TABLES_WITH_SMS_ID_INDEX, true)) {
                    $blueprint->dropIndex(['sms_id']);
                }
                $blueprint->dropColumn('sms_id');
            });
        }
    }

    public function down(): void {
        $schema = Schema::connection('tenant');

        foreach (array_keys(self::GATEWAY_TABLES) as $table) {
            $schema->table($table, function (Blueprint $blueprint) use ($table) {
                $column = $blueprint->unsignedInteger('sms_id')->default(0);
                if (in_array($table, self::GATEWAY_TABLES_WITH_SMS_ID_INDEX, true)) {
                    $column->index();
                }
            });
        }

        foreach (self::GATEWAY_TABLES as $table => $gateway) {
            DB::connection('tenant')->update(
                "UPDATE {$table} gateway_row
                    JOIN messages ON messages.provider_message_type = ? AND messages.provider_message_id = gateway_row.id
                SET gateway_row.sms_id = messages.id",
                [$gateway['alias']],
            );
        }

        $schema->table('messages', function (Blueprint $table) {
            $table->dropMorphs('provider_message');
            $table->renameColumn('messaging_plugin_slug', 'sms_gateway_plugin_slug');
        });

        $schema->rename('messages', 'sms');

        foreach (self::GATEWAY_TABLES_WITH_EXTERNAL_ID as $table) {
            $schema->table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('external_message_id', 'message_id');
            });
        }
    }
};

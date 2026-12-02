<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const array GATEWAY_TABLES_WITH_PROVIDER_ID = ['africas_talking_messages', 'textbee_messages', 'airtel_sms_messages'];

    private const array GATEWAY_TABLES = ['africas_talking_messages', 'textbee_messages', 'viber_messages', 'ego_sms_messages', 'airtel_sms_messages'];

    public function up(): void {
        $schema = Schema::connection('tenant');

        foreach (self::GATEWAY_TABLES_WITH_PROVIDER_ID as $table) {
            $schema->table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('message_id', 'provider_message_id');
            });
        }

        foreach (self::GATEWAY_TABLES as $table) {
            $schema->table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('sms_id', 'message_id');
            });
        }

        $schema->rename('sms', 'messages');

        $schema->table('messages', function (Blueprint $table) {
            $table->renameColumn('sms_gateway_plugin_slug', 'messaging_plugin_slug');
            $table->string('channel', 32)->default('sms')->after('body');
        });

        DB::connection('tenant')->table('messages')
            ->where('messaging_plugin_slug', 'viber_messaging')
            ->update(['channel' => 'viber']);
    }

    public function down(): void {
        $schema = Schema::connection('tenant');

        $schema->table('messages', function (Blueprint $table) {
            $table->dropColumn('channel');
            $table->renameColumn('messaging_plugin_slug', 'sms_gateway_plugin_slug');
        });

        $schema->rename('messages', 'sms');

        foreach (self::GATEWAY_TABLES as $table) {
            $schema->table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('message_id', 'sms_id');
            });
        }

        foreach (self::GATEWAY_TABLES_WITH_PROVIDER_ID as $table) {
            $schema->table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('provider_message_id', 'message_id');
            });
        }
    }
};

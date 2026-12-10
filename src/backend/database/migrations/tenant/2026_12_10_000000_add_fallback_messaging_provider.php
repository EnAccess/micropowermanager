<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /** The index was created while the table was still called `sms` and kept that name through the rename. */
    private const string RESEND_INDEX = 'sms_status_direction_attempts_index';

    public function up(): void {
        $schema = Schema::connection('tenant');

        $schema->table('main_settings', function (Blueprint $table) {
            $table->renameColumn('sms_gateway_plugin_slug', 'messaging_plugin_slug_primary');
        });

        $schema->table('main_settings', function (Blueprint $table) {
            $table->string('messaging_plugin_slug_secondary', 64)->nullable()->after('messaging_plugin_slug_primary');
        });

        $schema->table('messages', function (Blueprint $table) {
            $table->dropIndex(self::RESEND_INDEX);
            $table->dropColumn('attempts');
        });
    }

    public function down(): void {
        $schema = Schema::connection('tenant');

        $schema->table('messages', function (Blueprint $table) {
            $table->unsignedInteger('attempts')->default(0);
            $table->index(['status', 'direction', 'attempts'], self::RESEND_INDEX);
        });

        $schema->table('main_settings', function (Blueprint $table) {
            $table->dropColumn('messaging_plugin_slug_secondary');
            $table->renameColumn('messaging_plugin_slug_primary', 'sms_gateway_plugin_slug');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Person::latestPayment() looks up the newest payment of a payer by `payer_id` alone, so it
     * cannot use the (payer_type, payer_id) index and scans the table. The relation is read for
     * every person that is serialised, through the appended `is_active` attribute.
     */
    public function up(): void {
        Schema::connection('tenant')->table('payment_histories', function (Blueprint $table) {
            $table->index(['payer_id', 'created_at'], 'payment_histories_payer_id_created_at_index');
        });
    }

    public function down(): void {
        Schema::connection('tenant')->table('payment_histories', function (Blueprint $table) {
            $table->dropIndex('payment_histories_payer_id_created_at_index');
        });
    }
};

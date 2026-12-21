<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * The cluster and site dashboards add up revenue per site, connection type and connection
     * group. Each of those queries
     *  - finds the transactions of a set of meters by `transactions.message`,
     *  - finds the customers of a site by `addresses.city_id`,
     *  - and, through whereHasMorph('originalTransaction', '*'), first asks which payment
     *    providers exist in `transactions.original_transaction_type`.
     * Without these indexes every one of them scans the whole table.
     *
     * The index on the original transaction also serves the lookup from a payment provider's
     * transaction to its MPM transaction, morphOne(Transaction::class, 'original_transaction').
     */
    public function up(): void {
        Schema::connection('tenant')->table('transactions', function (Blueprint $table) {
            $table->index(['message', 'created_at'], 'transactions_message_created_at_index');
            $table->index(
                ['original_transaction_type', 'original_transaction_id'],
                'transactions_original_transaction_index'
            );
        });

        Schema::connection('tenant')->table('addresses', function (Blueprint $table) {
            $table->index('city_id', 'addresses_city_id_index');
        });
    }

    public function down(): void {
        Schema::connection('tenant')->table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_message_created_at_index');
            $table->dropIndex('transactions_original_transaction_index');
        });

        Schema::connection('tenant')->table('addresses', function (Blueprint $table) {
            $table->dropIndex('addresses_city_id_index');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        // Rows written before the morph map was introduced store the class name instead of the alias.
        DB::connection('tenant')->table('addresses')
            ->whereIn('owner_type', ['users', 'App\Models\User'])
            ->delete();
    }

    public function down(): void {}
};

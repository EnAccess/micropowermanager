<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::connection('tenant')->create('buyi_api_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('api_url')->nullable();
            $table->text('secret_key')->nullable();
            $table->unsignedInteger('sgc')->nullable();
            $table->unsignedSmallInteger('ti')->nullable();
            $table->unsignedSmallInteger('krn')->nullable();
            $table->timestamps();
        });

        Schema::connection('tenant')->create('buyi_transactions', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::connection('tenant')->dropIfExists('buyi_api_credentials');
        Schema::connection('tenant')->dropIfExists('buyi_transactions');
    }
};

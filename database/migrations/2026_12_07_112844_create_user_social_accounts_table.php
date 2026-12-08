<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {

        Schema::create('user_social_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('provider', 30);
            $table->string('provider_user_id');

            $table->string('provider_email')->nullable();
            $table->string('provider_name')->nullable();
            $table->string('avatar')->nullable();

            $table->timestamps();

            $table->unique(
                ['provider', 'provider_user_id'],
                'social_provider_user_unique'
            );

            $table->unique(
                ['user_id', 'provider'],
                'user_social_account_unique'
            );
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_social_accounts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('user_role_privacy_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('role', 20);

            $table->enum('profile_visibility', ['public', 'platform', 'private'])
                ->nullable();

            $table->boolean('allow_search_indexing')->default(false);

            $table->boolean('show_hourly_rate')->nullable();
            $table->boolean('show_availability')->nullable();
            $table->boolean('show_company_profile')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'role']);
            $table->index(['role', 'profile_visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_role_privacy_settings');
    }

};

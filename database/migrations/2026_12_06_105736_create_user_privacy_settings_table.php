<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('user_privacy_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->boolean('show_online_status')->default(true);
            $table->boolean('show_last_seen')->default(false);

            $table->enum('who_can_message', ['everyone', 'nobody'])
                ->default('everyone');

            $table->boolean('allow_attachments')->default(true);
            $table->boolean('show_reviews')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_privacy_settings');
    }

};

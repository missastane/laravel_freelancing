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

        Schema::create('deferred_notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('notification_type');
            $table->string('channel', 16);
            $table->string('category', 64);

            $table->json('data');

            $table->dateTime('scheduled_at')->index();
            $table->dateTime('sent_at')->nullable()->index();

            $table->unsignedTinyInteger('status')
                ->default(1)
                ->comment('1 => pending, 2 => sent, 3 => cancelled, 4 => failed')
                ->index();

            $table->timestamps();

            $table->index(
                ['status', 'scheduled_at', 'user_id'],
                'deferred_notifications_processing_index'
            );
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deferred_notifications');
    }
};

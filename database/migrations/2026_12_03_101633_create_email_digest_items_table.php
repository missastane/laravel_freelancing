<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('email_digest_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('notification_type');
            $table->string('category');
            $table->string('subject');
            $table->text('message');
            $table->text('action_url')->nullable();
            $table->json('metadata')->nullable();

            $table->dateTime('scheduled_at')->index();
            $table->dateTime('sent_at')->nullable()->index();
            $table->tinyInteger('status')->default(1)
                ->comment('1 => pending, 2 => sent, 3 => canceled, 4 => failed')->index();

            $table->timestamps();

            $table->index(
                ['user_id', 'sent_at', 'scheduled_at'],
                'email_digest_items_pending_index'
            );
            $table->index(
                ['status', 'scheduled_at', 'user_id'],
                'email_digest_items_processing_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_digest_items');
    }
};

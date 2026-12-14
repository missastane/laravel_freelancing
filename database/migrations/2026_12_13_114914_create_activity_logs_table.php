
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('event_key', 120);
            $table->string('category', 50);
            $table->string('severity', 20)->default('info');

            $table->string('context_role', 30)->nullable();

            $table->nullableMorphs('subject');

            $table->json('metadata')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                ['user_id', 'created_at'],
                'activity_logs_user_created_index'
            );

            $table->index(
                ['user_id', 'category', 'created_at'],
                'activity_logs_user_category_created_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};

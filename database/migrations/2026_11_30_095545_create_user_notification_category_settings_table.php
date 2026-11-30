<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_notification_category_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->enum('role', ['employer', 'freelancer', 'admin']);

            $table->string('category', 50);

            $table->boolean('enabled')->default(true);

            $table->timestamps();

            $table->unique(
                ['user_id', 'role', 'category'],
                'user_notification_category_settings_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notification_category_settings');
    }
};
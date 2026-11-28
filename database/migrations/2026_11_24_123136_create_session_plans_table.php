
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_plans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('coach_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('group_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('topic');
            $table->string('category', 100);

            $table->date('session_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('location')->nullable();

            $table->json('equipment')->nullable();
            $table->json('activities')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['group_id', 'session_date']);
            $table->index(['coach_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_plans');
    }
};

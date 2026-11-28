
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_lists', function (Blueprint $table) {
            $table->id();

            $table->foreignId('term_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('group_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('name');
            $table->text('description')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['group_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_lists');
    }
};

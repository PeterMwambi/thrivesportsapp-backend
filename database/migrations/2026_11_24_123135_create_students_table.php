
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            $table->foreignId('school_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('group_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('gender', 20)->nullable();
            $table->string('grade', 50)->nullable();
            $table->date('date_of_birth')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['group_id', 'first_name', 'last_name']);
            $table->index(['school_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};


<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_students', function (Blueprint $table) {
            $table->id();

            $table->foreignId('attendance_list_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('recorded_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('date');

            $table->json('students');

            $table->timestamps();

            $table->unique(['attendance_list_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_students');
    }
};

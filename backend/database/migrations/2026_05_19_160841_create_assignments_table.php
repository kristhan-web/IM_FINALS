<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('assignments', function (Blueprint $table) {

        $table->id();

        $table->foreignId('concern_id')
              ->constrained()
              ->onDelete('cascade');

        $table->foreignId('department_id')
              ->constrained()
              ->onDelete('cascade');

        $table->foreignId('assigned_by')
              ->constrained('users')
              ->onDelete('cascade');

        $table->text('remarks')->nullable();

        $table->date('deadline')->nullable();

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};

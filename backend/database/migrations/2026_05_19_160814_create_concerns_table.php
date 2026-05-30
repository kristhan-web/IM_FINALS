<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concerns', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');

            $table->string('title');
            $table->text('description');
            $table->string('category')->nullable();

            $table->enum('status', [
                'pending',
                'assigned',
                'in_progress',
                'resolved',
                'rejected'
            ])->default('pending');

            $table->enum('priority', [
                'low',
                'medium',
                'high'
            ])->default('medium');

            $table->string('attachment')->nullable();

            // Added for staff assignment & remarks
            $table->foreignId('assigned_to')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->text('remarks')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concerns');
    }
};
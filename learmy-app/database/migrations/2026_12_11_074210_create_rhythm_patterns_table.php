<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rhythm_patterns', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('genre')->nullable();
            $table->string('time_signature')->default('4/4');
            $table->unsignedSmallInteger('bpm_default')->default(100);
            $table->string('difficulty')->default('beginner');
            // Array of steps: [{action: down|up|accent|mute|rest, label: string}]
            $table->json('steps');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rhythm_patterns');
    }
};

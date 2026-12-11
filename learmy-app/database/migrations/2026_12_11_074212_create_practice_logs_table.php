<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_logs', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_token')->index();
            $table->string('activity_type'); // lesson | rhythm-pattern | song
            $table->foreignId('song_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('rhythm_pattern_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('accuracy')->nullable();
            $table->unsignedTinyInteger('rhythm_score')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->date('practiced_on')->index();
            $table->timestamps();

            $table->index(['visitor_token', 'practiced_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_logs');
    }
};

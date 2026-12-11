<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('songs', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('artist')->nullable();
            $table->string('movie')->nullable();
            $table->string('language')->nullable();
            $table->string('category')->default('general');
            $table->string('difficulty')->default('beginner');
            $table->unsignedSmallInteger('bpm')->default(100);
            $table->string('time_signature')->default('4/4');
            // [{name, notes:[...], root}] guitar/piano chord voicings
            $table->json('chords')->nullable();
            // Tutor melody steps: [{note,label,sargam,beats}]
            $table->json('melody')->nullable();
            $table->foreignId('rhythm_pattern_id')->nullable()->constrained('rhythm_patterns')->nullOnDelete();
            $table->unsignedInteger('trend_rank')->nullable();
            $table->unsignedBigInteger('weekly_plays')->default(0);
            $table->boolean('is_published')->default(true);
            $table->text('source_note')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'trend_rank']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('songs');
    }
};

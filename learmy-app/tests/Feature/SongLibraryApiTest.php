<?php

namespace Tests\Feature;

use App\Models\PracticeLog;
use App\Models\Song;
use Database\Seeders\RhythmPatternSeeder;
use Database\Seeders\SongSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SongLibraryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RhythmPatternSeeder::class, SongSeeder::class]);
    }

    public function test_songs_index_returns_trending_first(): void
    {
        $response = $this->getJson('/api/songs');

        $response->assertOk()
            ->assertJsonPath('songs.0.slug', 'pop-chord-loop-i-v-vi-iv')
            ->assertJsonPath('songs.0.trend_rank', 1)
            ->assertJsonCount(7, 'songs');
    }

    public function test_song_show_by_slug_includes_pattern(): void
    {
        $this->getJson('/api/songs/ode-to-joy')
            ->assertOk()
            ->assertJsonPath('song.title', 'Ode to Joy')
            ->assertJsonPath('song.rhythm_pattern.slug', 'basic-down-strums');
    }

    public function test_rhythm_patterns_index(): void
    {
        $this->getJson('/api/rhythm-patterns')
            ->assertOk()
            ->assertJsonCount(7, 'patterns')
            ->assertJsonPath('patterns.0.steps.0.action', 'accent'); // "6/8 Groove" sorts first by name
    }

    public function test_seo_song_page_renders_chords_and_sargam(): void
    {
        $this->get('/songs/sargam-sa-re-ga-ma-practice')
            ->assertOk()
            ->assertSee('Sa Re Ga Ma', false)
            ->assertSee('/studio?song=sargam-sa-re-ga-ma-practice', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/songs/ode-to-joy', false);
    }

    public function test_practice_log_increments_song_plays_and_streak(): void
    {
        $song = Song::where('slug', 'ode-to-joy')->first();
        $before = $song->weekly_plays;

        $this->postJson('/api/practice-logs', [
            'visitor_token' => 'test-visitor-1',
            'activity_type' => 'song',
            'song_id' => $song->id,
            'accuracy' => 90,
            'rhythm_score' => 80,
            'duration_seconds' => 600,
        ])->assertCreated()
            ->assertJsonPath('streak.streak_days', 1)
            ->assertJsonPath('streak.practiced_today', true);

        $this->assertSame($before + 1, $song->fresh()->weekly_plays);

        // Backdate one log to yesterday; a new log today makes a 2-day streak.
        PracticeLog::query()->update(['practiced_on' => now()->subDay()->toDateString()]);

        $this->postJson('/api/practice-logs', [
            'visitor_token' => 'test-visitor-1',
            'activity_type' => 'lesson',
            'accuracy' => 70,
            'duration_seconds' => 300,
        ])->assertCreated()
            ->assertJsonPath('streak.streak_days', 2);

        $this->getJson('/api/practice-logs/streak?visitor_token=test-visitor-1')
            ->assertOk()
            ->assertJsonPath('streak_days', 2)
            ->assertJsonPath('total_sessions', 2);
    }
}

<?php

namespace Database\Seeders;

use App\Models\RhythmPattern;
use Illuminate\Database\Seeder;

class RhythmPatternSeeder extends Seeder
{
    private function steps(array $pairs): array
    {
        return array_map(fn ($p) => ['action' => $p[0], 'label' => $p[1]], $pairs);
    }

    public function run(): void
    {
        $patterns = [
            [
                'slug' => 'basic-down-strums',
                'name' => 'Basic Down Strums',
                'description' => 'The first pattern every guitarist learns: clean down-strokes on every beat.',
                'genre' => 'Basics',
                'time_signature' => '4/4',
                'bpm_default' => 90,
                'difficulty' => 'beginner',
                'steps' => $this->steps([
                    ['accent', 'D'], ['rest', '·'], ['down', 'D'], ['rest', '·'],
                    ['down', 'D'], ['rest', '·'], ['down', 'D'], ['rest', '·'],
                ]),
            ],
            [
                'slug' => 'pop-d-du-udu',
                'name' => 'Pop Pattern · D-DU-UDU',
                'description' => 'The most-used strumming pattern in Hindi pop and Bollywood ballads.',
                'genre' => 'Pop / Bollywood',
                'time_signature' => '4/4',
                'bpm_default' => 96,
                'difficulty' => 'beginner',
                'steps' => $this->steps([
                    ['accent', 'D'], ['rest', '·'], ['down', 'D'], ['up', 'U'],
                    ['rest', '·'], ['up', 'U'], ['down', 'D'], ['up', 'U'],
                ]),
            ],
            [
                'slug' => 'folk-strum',
                'name' => 'Folk Strum',
                'description' => 'Easy-going folk feel with muted brushes between the strums.',
                'genre' => 'Folk',
                'time_signature' => '4/4',
                'bpm_default' => 100,
                'difficulty' => 'beginner',
                'steps' => $this->steps([
                    ['accent', 'D'], ['mute', 'x'], ['up', 'U'], ['down', 'D'],
                    ['mute', 'x'], ['up', 'U'], ['down', 'D'], ['up', 'U'],
                ]),
            ],
            [
                'slug' => 'keherwa-8-beat',
                'name' => 'Keherwa 8-Beat (Theka)',
                'description' => 'The classic Indian keherwa taal cycle — Dha Ge Na Ti | Na Ke Dhi Na.',
                'genre' => 'Indian Classical / Bhajan',
                'time_signature' => '4/4',
                'bpm_default' => 110,
                'difficulty' => 'intermediate',
                'steps' => $this->steps([
                    ['accent', 'Dha'], ['up', 'Ge'], ['down', 'Na'], ['up', 'Ti'],
                    ['accent', 'Na'], ['mute', 'Ke'], ['down', 'Dhi'], ['up', 'Na'],
                ]),
            ],
            [
                'slug' => 'lofi-chill',
                'name' => 'Lo-Fi Chill',
                'description' => 'Sparse, lazy groove — space is the point. Great for chill progressions.',
                'genre' => 'Lo-Fi',
                'time_signature' => '4/4',
                'bpm_default' => 76,
                'difficulty' => 'beginner',
                'steps' => $this->steps([
                    ['accent', 'D'], ['rest', '·'], ['rest', '·'], ['up', 'U'],
                    ['rest', '·'], ['down', 'D'], ['rest', '·'], ['up', 'U'],
                ]),
            ],
            [
                'slug' => 'waltz-3-4',
                'name' => 'Waltz · 1-2-3',
                'description' => 'Three-beat sway — bass note then two soft brushes. Hymns and old melodies love it.',
                'genre' => 'Folk / Hymn',
                'time_signature' => '3/4',
                'bpm_default' => 120,
                'difficulty' => 'beginner',
                'steps' => $this->steps([
                    ['accent', 'D'], ['up', 'u'], ['up', 'u'],
                    ['down', 'D'], ['up', 'u'], ['up', 'u'],
                ]),
            ],
            [
                'slug' => 'six-eight-groove',
                'name' => '6/8 Groove',
                'description' => 'Compound-meter swing in two big beats of three — ballads and bhajans.',
                'genre' => 'Ballad',
                'time_signature' => '6/8',
                'bpm_default' => 90,
                'difficulty' => 'intermediate',
                'steps' => $this->steps([
                    ['accent', 'D'], ['up', 'u'], ['up', 'u'],
                    ['down', 'D'], ['mute', 'x'], ['up', 'u'],
                ]),
            ],
        ];

        foreach ($patterns as $pattern) {
            RhythmPattern::updateOrCreate(['slug' => $pattern['slug']], $pattern);
        }
    }
}

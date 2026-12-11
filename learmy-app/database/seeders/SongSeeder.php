<?php

namespace Database\Seeders;

use App\Models\RhythmPattern;
use App\Models\Song;
use Illuminate\Database\Seeder;

class SongSeeder extends Seeder
{
    private function n(string $note, string $label, ?string $sargam = null): array
    {
        return ['note' => $note, 'label' => $label, 'sargam' => $sargam, 'beats' => 1];
    }

    private function chord(string $name, array $notes, string $root): array
    {
        return ['name' => $name, 'notes' => $notes, 'root' => $root];
    }

    public function run(): void
    {
        $patternId = fn (string $slug) => RhythmPattern::where('slug', $slug)->value('id');

        $songs = [
            [
                'slug' => 'pop-chord-loop-i-v-vi-iv',
                'title' => 'Pop Chord Loop (C–G–Am–F)',
                'artist' => 'Practice Jam Track',
                'language' => 'Instrumental',
                'category' => 'trending',
                'difficulty' => 'beginner',
                'bpm' => 100,
                'time_signature' => '4/4',
                'chords' => [
                    $this->chord('C', ['C3', 'E3', 'G3', 'C4'], 'C4'),
                    $this->chord('G', ['G2', 'B2', 'D3', 'G3'], 'G3'),
                    $this->chord('Am', ['A2', 'C3', 'E3', 'A3'], 'A3'),
                    $this->chord('F', ['F2', 'A2', 'C3', 'F3'], 'F3'),
                ],
                'melody' => [
                    $this->n('C4', 'C'), $this->n('G4', 'G'), $this->n('A4', 'A'), $this->n('F4', 'F'),
                    $this->n('C4', 'C'), $this->n('G4', 'G'), $this->n('A4', 'A'), $this->n('F4', 'F'),
                ],
                'rhythm_pattern_slug' => 'pop-d-du-udu',
                'trend_rank' => 1,
                'source_note' => 'Original practice jam over the classic I–V–vi–IV loop. Play the chord roots below, then strum the full chords on the Instrument Stage.',
            ],
            [
                'slug' => 'sargam-sa-re-ga-ma-practice',
                'title' => 'Sargam Practice · Sa Re Ga Ma Pa Dha Ni Sa',
                'artist' => 'Traditional exercise',
                'language' => 'Sargam',
                'category' => 'indian-classical',
                'difficulty' => 'beginner',
                'bpm' => 90,
                'time_signature' => '4/4',
                'chords' => [
                    $this->chord('C', ['C3', 'E3', 'G3', 'C4'], 'C4'),
                ],
                'melody' => [
                    $this->n('C4', 'Sa', 'Sa'), $this->n('D4', 'Re', 'Re'), $this->n('E4', 'Ga', 'Ga'), $this->n('F4', 'Ma', 'Ma'),
                    $this->n('G4', 'Pa', 'Pa'), $this->n('A4', 'Dha', 'Dha'), $this->n('B4', 'Ni', 'Ni'), $this->n('C5', 'Sa', 'Sa'),
                    $this->n('B4', 'Ni', 'Ni'), $this->n('A4', 'Dha', 'Dha'), $this->n('G4', 'Pa', 'Pa'), $this->n('F4', 'Ma', 'Ma'),
                    $this->n('E4', 'Ga', 'Ga'), $this->n('D4', 'Re', 'Re'), $this->n('C4', 'Sa', 'Sa'),
                ],
                'rhythm_pattern_slug' => 'keherwa-8-beat',
                'trend_rank' => 2,
                'source_note' => 'Traditional Bilawal sargam exercise — ascending and descending Sa to Sa.',
            ],
            [
                'slug' => 'ode-to-joy',
                'title' => 'Ode to Joy',
                'artist' => 'Ludwig van Beethoven',
                'language' => 'English (Instrumental)',
                'category' => 'western-classic',
                'difficulty' => 'beginner',
                'bpm' => 112,
                'time_signature' => '4/4',
                'chords' => [
                    $this->chord('C', ['C3', 'E3', 'G3', 'C4'], 'C4'),
                    $this->chord('G', ['G2', 'B2', 'D3', 'G3'], 'G3'),
                    $this->chord('F', ['F2', 'A2', 'C3', 'F3'], 'F3'),
                ],
                'melody' => [
                    $this->n('E4', 'E'), $this->n('E4', 'E'), $this->n('F4', 'F'), $this->n('G4', 'G'),
                    $this->n('G4', 'G'), $this->n('F4', 'F'), $this->n('E4', 'E'), $this->n('D4', 'D'),
                    $this->n('C4', 'C'), $this->n('C4', 'C'), $this->n('D4', 'D'), $this->n('E4', 'E'),
                    $this->n('E4', 'E'), $this->n('D4', 'D'), $this->n('D4', 'D'),
                ],
                'rhythm_pattern_slug' => 'basic-down-strums',
                'trend_rank' => 3,
                'source_note' => 'Public-domain melody (Beethoven, Symphony No. 9). Simplified one-note-per-beat practice arrangement.',
            ],
            [
                'slug' => 'happy-birthday',
                'title' => 'Happy Birthday',
                'artist' => 'Traditional',
                'language' => 'English',
                'category' => 'celebration',
                'difficulty' => 'beginner',
                'bpm' => 104,
                'time_signature' => '3/4',
                'chords' => [
                    $this->chord('G', ['G2', 'B2', 'D3', 'G3'], 'G3'),
                    $this->chord('C', ['C3', 'E3', 'G3', 'C4'], 'C4'),
                    $this->chord('D7', ['D3', 'F#3', 'A3', 'C4'], 'D4'),
                    $this->chord('Em', ['E2', 'G2', 'B2', 'E3'], 'E3'),
                ],
                'melody' => [
                    $this->n('G4', 'G'), $this->n('G4', 'G'), $this->n('A4', 'A'), $this->n('G4', 'G'), $this->n('C5', 'C'), $this->n('B4', 'B'),
                    $this->n('G4', 'G'), $this->n('G4', 'G'), $this->n('A4', 'A'), $this->n('G4', 'G'), $this->n('D5', 'D'), $this->n('C5', 'C'),
                    $this->n('G4', 'G'), $this->n('G4', 'G'), $this->n('G5', 'G'), $this->n('E5', 'E'), $this->n('C5', 'C'), $this->n('B4', 'B'), $this->n('A4', 'A'),
                    $this->n('F4', 'F'), $this->n('F4', 'F'), $this->n('E4', 'E'), $this->n('C4', 'C'), $this->n('D4', 'D'), $this->n('G4', 'G'),
                ],
                'rhythm_pattern_slug' => 'waltz-3-4',
                'trend_rank' => 4,
                'source_note' => 'Public-domain traditional melody in G major. Simplified practice arrangement (one note per beat).',
            ],
            [
                'slug' => 'twinkle-twinkle-little-star',
                'title' => 'Twinkle Twinkle Little Star',
                'artist' => 'Traditional',
                'language' => 'English',
                'category' => 'kids',
                'difficulty' => 'beginner',
                'bpm' => 100,
                'time_signature' => '4/4',
                'chords' => [
                    $this->chord('C', ['C3', 'E3', 'G3', 'C4'], 'C4'),
                    $this->chord('F', ['F2', 'A2', 'C3', 'F3'], 'F3'),
                    $this->chord('G', ['G2', 'B2', 'D3', 'G3'], 'G3'),
                    $this->chord('Am', ['A2', 'C3', 'E3', 'A3'], 'A3'),
                ],
                'melody' => [
                    $this->n('C4', 'C'), $this->n('C4', 'C'), $this->n('G4', 'G'), $this->n('G4', 'G'), $this->n('A4', 'A'), $this->n('A4', 'A'), $this->n('G4', 'G'),
                    $this->n('F4', 'F'), $this->n('F4', 'F'), $this->n('E4', 'E'), $this->n('E4', 'E'), $this->n('D4', 'D'), $this->n('D4', 'D'), $this->n('C4', 'C'),
                ],
                'rhythm_pattern_slug' => 'basic-down-strums',
                'trend_rank' => null,
                'source_note' => 'Public-domain traditional melody. Simplified practice arrangement.',
            ],
            [
                'slug' => 'amazing-grace',
                'title' => 'Amazing Grace',
                'artist' => 'Traditional hymn',
                'language' => 'English',
                'category' => 'hymn',
                'difficulty' => 'beginner',
                'bpm' => 72,
                'time_signature' => '3/4',
                'chords' => [
                    $this->chord('C', ['C3', 'E3', 'G3', 'C4'], 'C4'),
                    $this->chord('F', ['F2', 'A2', 'C3', 'F3'], 'F3'),
                    $this->chord('Am', ['A2', 'C3', 'E3', 'A3'], 'A3'),
                ],
                'melody' => [
                    $this->n('G4', 'G'), $this->n('C5', 'C'), $this->n('E5', 'E'), $this->n('C5', 'C'),
                    $this->n('E5', 'E'), $this->n('D5', 'D'), $this->n('C5', 'C'), $this->n('A4', 'A'),
                    $this->n('C5', 'C'), $this->n('G4', 'G'), $this->n('C5', 'C'), $this->n('E5', 'E'),
                    $this->n('D5', 'D'), $this->n('C5', 'C'), $this->n('G4', 'G'),
                ],
                'rhythm_pattern_slug' => 'waltz-3-4',
                'trend_rank' => null,
                'source_note' => 'Public-domain traditional hymn tune (New Britain). Simplified practice arrangement.',
            ],
            [
                'slug' => 'bollywood-keherwa-jam',
                'title' => 'Bollywood Keherwa Jam (Am–F–C–G)',
                'artist' => 'Practice Jam Track',
                'language' => 'Hindi (Instrumental Jam)',
                'category' => 'trending',
                'difficulty' => 'intermediate',
                'bpm' => 110,
                'time_signature' => '4/4',
                'chords' => [
                    $this->chord('Am', ['A2', 'C3', 'E3', 'A3'], 'A3'),
                    $this->chord('F', ['F2', 'A2', 'C3', 'F3'], 'F3'),
                    $this->chord('C', ['C3', 'E3', 'G3', 'C4'], 'C4'),
                    $this->chord('G', ['G2', 'B2', 'D3', 'G3'], 'G3'),
                ],
                'melody' => [
                    $this->n('A4', 'A'), $this->n('F4', 'F'), $this->n('C5', 'C'), $this->n('G4', 'G'),
                    $this->n('A4', 'A'), $this->n('F4', 'F'), $this->n('C5', 'C'), $this->n('G4', 'G'),
                ],
                'rhythm_pattern_slug' => 'keherwa-8-beat',
                'trend_rank' => 5,
                'source_note' => 'Original practice jam over the Am–F–C–G loop with a keherwa 8-beat pattern. Play chord roots, then strum chords on the Instrument Stage.',
            ],
        ];

        foreach ($songs as $song) {
            $slug = $song['slug'];
            $patternSlug = $song['rhythm_pattern_slug'];
            unset($song['rhythm_pattern_slug']);

            Song::updateOrCreate(
                ['slug' => $slug],
                [...$song, 'rhythm_pattern_id' => $patternId($patternSlug)],
            );
        }
    }
}

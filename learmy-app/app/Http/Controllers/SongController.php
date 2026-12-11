<?php

namespace App\Http\Controllers;

use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SongController extends Controller
{
    /** GET /api/songs — published songs, trending first. */
    public function index(Request $request): JsonResponse
    {
        $query = Song::published()
            ->with('rhythmPattern')
            ->orderByRaw('trend_rank IS NULL')
            ->orderBy('trend_rank')
            ->orderByDesc('weekly_plays');

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%")
                    ->orWhere('movie', 'like', "%{$search}%");
            });
        }

        return response()->json(['songs' => $query->get()]);
    }

    /** GET /api/songs/{slug} */
    public function show(string $slug): JsonResponse
    {
        $song = Song::published()->with('rhythmPattern')->where('slug', $slug)->first();

        if (! $song) {
            return response()->json(['message' => 'Song not found.'], 404);
        }

        return response()->json(['song' => $song]);
    }

    /** GET /songs/{slug} — server-rendered SEO page (chords, sargam, pattern). */
    public function showPage(Song $song): View
    {
        abort_unless($song->is_published, 404);

        $song->load('rhythmPattern');

        $related = Song::published()
            ->where('category', $song->category)
            ->whereKeyNot($song->id)
            ->orderByRaw('trend_rank IS NULL')
            ->orderBy('trend_rank')
            ->limit(4)
            ->get();

        return view('songs.show', compact('song', 'related'));
    }
}

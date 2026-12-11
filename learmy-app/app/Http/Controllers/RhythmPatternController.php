<?php

namespace App\Http\Controllers;

use App\Models\RhythmPattern;
use Illuminate\Http\JsonResponse;

class RhythmPatternController extends Controller
{
    /** GET /api/rhythm-patterns */
    public function index(): JsonResponse
    {
        return response()->json([
            'patterns' => RhythmPattern::published()->orderBy('name')->get(),
        ]);
    }

    /** GET /api/rhythm-patterns/{slug} */
    public function show(string $slug): JsonResponse
    {
        $pattern = RhythmPattern::published()->where('slug', $slug)->first();

        if (! $pattern) {
            return response()->json(['message' => 'Rhythm pattern not found.'], 404);
        }

        return response()->json(['pattern' => $pattern]);
    }
}

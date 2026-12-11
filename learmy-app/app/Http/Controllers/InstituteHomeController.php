<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Models\RhythmPattern;
use App\Models\Song;
use Illuminate\View\View;

class InstituteHomeController extends Controller
{
    /**
     * GET / — in single-institution mode this is the academy's public
     * homepage; otherwise (SaaS mode / no institute yet) it serves the
     * Studio app itself.
     */
    public function home(): View
    {
        try {
            $institute = Institute::primary();
        } catch (\Throwable) {
            // Database not migrated yet (fresh install) — fall back to Studio.
            $institute = null;
        }

        if (! config('learmy.single_institute', true) || ! $institute) {
            return view('studio');
        }

        return view('institute-home', [
            'institute' => $institute,
            'songs' => Song::published()
                ->orderByRaw('trend_rank IS NULL')->orderBy('trend_rank')
                ->orderByDesc('weekly_plays')->limit(6)->get(),
            'patternsCount' => RhythmPattern::published()->count(),
        ]);
    }
}

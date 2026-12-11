<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use Illuminate\Http\JsonResponse;

class InstituteController extends Controller
{
    /**
     * GET /api/institute — public branding of the single institution
     * (used by the Studio header). In SaaS mode this returns the
     * primary institute too, or null when none exists yet.
     */
    public function publicProfile(): JsonResponse
    {
        $institute = Institute::primary();

        return response()->json([
            'single_mode' => (bool) config('learmy.single_institute', true),
            'institute' => $institute ? [
                'name' => $institute->name,
                'slug' => $institute->slug,
                'tagline' => $institute->tagline,
                'logo_url' => $institute->logo_url,
                'primary_color' => $institute->primary_color,
                'phone' => $institute->phone,
            ] : null,
        ]);
    }
}

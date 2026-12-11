<?php

use App\Http\Controllers\InstituteController;
use App\Http\Controllers\MusicTutorController;
use App\Http\Controllers\PracticeLogController;
use App\Http\Controllers\RhythmPatternController;
use App\Http\Controllers\SongController;
use Illuminate\Support\Facades\Route;

Route::post('/ai-feedback', [MusicTutorController::class, 'aiFeedback']);
Route::post('/leads', [MusicTutorController::class, 'storeLead']);

Route::get('/songs', [SongController::class, 'index']);
Route::get('/songs/{slug}', [SongController::class, 'show']);

Route::get('/rhythm-patterns', [RhythmPatternController::class, 'index']);
Route::get('/rhythm-patterns/{slug}', [RhythmPatternController::class, 'show']);

Route::get('/institute', [InstituteController::class, 'publicProfile']);

Route::post('/practice-logs', [PracticeLogController::class, 'store']);
Route::get('/practice-logs/streak', [PracticeLogController::class, 'streak']);

<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\RoutineController;


// ── Teachers ──────────────────────────────────────────────
Route::get    ('teachers',       [TeacherController::class, 'index']);
Route::get    ('teachers/{id}',  [TeacherController::class, 'show']);
Route::post   ('teachers',       [TeacherController::class, 'store']);
Route::put    ('teachers/{id}',  [TeacherController::class, 'update']);
Route::delete ('teachers/{id}',  [TeacherController::class, 'destroy']);

// ── Subjects ──────────────────────────────────────────────
Route::get    ('subjects',       [SubjectController::class, 'index']);
Route::get    ('subjects/{id}',  [SubjectController::class, 'show']);
Route::post   ('subjects',       [SubjectController::class, 'store']);
Route::put    ('subjects/{id}',  [SubjectController::class, 'update']);
Route::delete ('subjects/{id}',  [SubjectController::class, 'destroy']);

// ── Classes ───────────────────────────────────────────────
Route::get    ('classes',        [ClassController::class, 'index']);
Route::get    ('classes/{id}',   [ClassController::class, 'show']);
Route::post   ('classes',        [ClassController::class, 'store']);
Route::put    ('classes/{id}',   [ClassController::class, 'update']);
Route::delete ('classes/{id}',   [ClassController::class, 'destroy']);

// ── Sections ──────────────────────────────────────────────
// GET /api/sections?class_id=xxx  — filter by class
Route::get    ('sections',       [SectionController::class, 'index']);
Route::get    ('sections/{id}',  [SectionController::class, 'show']);
Route::post   ('sections',       [SectionController::class, 'store']);
Route::put    ('sections/{id}',  [SectionController::class, 'update']);
Route::delete ('sections/{id}',  [SectionController::class, 'destroy']);

// ── Periods ───────────────────────────────────────────────
Route::get    ('periods',        [PeriodController::class, 'index']);
Route::get    ('periods/{id}',   [PeriodController::class, 'show']);
Route::post   ('periods',        [PeriodController::class, 'store']);
Route::put    ('periods/{id}',   [PeriodController::class, 'update']);
Route::delete ('periods/{id}',   [PeriodController::class, 'destroy']);

// ── Routines (Timetable) ──────────────────────────────────

// Specific routes MUST come before {id} wildcard routes
Route::delete ('routines/clear',                    [RoutineController::class, 'clearAll']);
Route::delete ('routines/clear-section/{sectionId}',[RoutineController::class, 'clearSection']);
Route::post   ('routines/bulk-store',               [RoutineController::class, 'bulkStore']);

// Standard CRUD
Route::get    ('routines',       [RoutineController::class, 'index']);
Route::get    ('routines/{id}',  [RoutineController::class, 'show']);
Route::post   ('routines',       [RoutineController::class, 'store']);
Route::put    ('routines/{id}',  [RoutineController::class, 'update']);
Route::delete ('routines/{id}',  [RoutineController::class, 'destroy']);

// ── Soft Delete — Restore & Force Delete ─────────────────
Route::post   ('teachers/{id}/restore',  [TeacherController::class, 'restore']);
Route::delete ('teachers/{id}/force',    [TeacherController::class, 'forceDelete']);

Route::post   ('subjects/{id}/restore',  [SubjectController::class, 'restore']);
Route::delete ('subjects/{id}/force',    [SubjectController::class, 'forceDelete']);

Route::post   ('classes/{id}/restore',   [ClassController::class, 'restore']);
Route::delete ('classes/{id}/force',     [ClassController::class, 'forceDelete']);

Route::post   ('sections/{id}/restore',  [SectionController::class, 'restore']);
Route::delete ('sections/{id}/force',    [SectionController::class, 'forceDelete']);

Route::post   ('periods/{id}/restore',   [PeriodController::class, 'restore']);
Route::delete ('periods/{id}/force',     [PeriodController::class, 'forceDelete']);

Route::post   ('routines/{id}/restore',  [RoutineController::class, 'restore']);
Route::delete ('routines/{id}/force',    [RoutineController::class, 'forceDelete']);
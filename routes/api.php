<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\ClassController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\RoutineController;

// ── PUBLIC ──────────────────────────────────────────────────
Route::post('auth/login',            [AuthController::class, 'login']);
Route::post('auth/register-school',  [AuthController::class, 'registerSchool']);

// ── PROTECTED ───────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'school.tenant'])->group(function () {

    // Auth
    Route::post('auth/logout',       [AuthController::class, 'logout']);
    Route::get('auth/me',            [AuthController::class, 'me']);
    Route::get('auth/permissions',   [AuthController::class, 'getPermissions']);
    Route::post('auth/permissions',  [AuthController::class, 'savePermissions']);

    // Platform admin — school management
    Route::get('platform/schools',          [AuthController::class, 'listSchools']);
    Route::patch('platform/schools/{id}',   [AuthController::class, 'updateSchool']);

    // ── School-scoped data ─────────────────────────────────
    // Teachers
    Route::get('teachers',                [TeacherController::class, 'index']);
    Route::post('teachers',               [TeacherController::class, 'store']);
    Route::get('teachers/{id}',           [TeacherController::class, 'show']);
    Route::put('teachers/{id}',           [TeacherController::class, 'update']);
    Route::delete('teachers/{id}',        [TeacherController::class, 'destroy']);
    Route::post('teachers/{id}/restore',  [TeacherController::class, 'restore']);
    Route::delete('teachers/{id}/force',  [TeacherController::class, 'forceDelete']);

    // Subjects
    Route::get('subjects',                [SubjectController::class, 'index']);
    Route::post('subjects',               [SubjectController::class, 'store']);
    Route::get('subjects/{id}',           [SubjectController::class, 'show']);
    Route::put('subjects/{id}',           [SubjectController::class, 'update']);
    Route::delete('subjects/{id}',        [SubjectController::class, 'destroy']);
    Route::post('subjects/{id}/restore',  [SubjectController::class, 'restore']);
    Route::delete('subjects/{id}/force',  [SubjectController::class, 'forceDelete']);

    // Classes
    Route::get('classes',                 [ClassController::class, 'index']);
    Route::post('classes',                [ClassController::class, 'store']);
    Route::get('classes/{id}',            [ClassController::class, 'show']);
    Route::put('classes/{id}',            [ClassController::class, 'update']);
    Route::delete('classes/{id}',         [ClassController::class, 'destroy']);
    Route::post('classes/{id}/restore',   [ClassController::class, 'restore']);
    Route::delete('classes/{id}/force',   [ClassController::class, 'forceDelete']);

    // Sections
    Route::get('sections',                [SectionController::class, 'index']);
    Route::post('sections',               [SectionController::class, 'store']);
    Route::get('sections/{id}',           [SectionController::class, 'show']);
    Route::put('sections/{id}',           [SectionController::class, 'update']);
    Route::delete('sections/{id}',        [SectionController::class, 'destroy']);
    Route::post('sections/{id}/restore',  [SectionController::class, 'restore']);
    Route::delete('sections/{id}/force',  [SectionController::class, 'forceDelete']);

    // Periods
    Route::get('periods',                 [PeriodController::class, 'index']);
    Route::post('periods',                [PeriodController::class, 'store']);
    Route::get('periods/{id}',            [PeriodController::class, 'show']);
    Route::put('periods/{id}',            [PeriodController::class, 'update']);
    Route::delete('periods/{id}',         [PeriodController::class, 'destroy']);
    Route::post('periods/{id}/restore',   [PeriodController::class, 'restore']);
    Route::delete('periods/{id}/force',   [PeriodController::class, 'forceDelete']);

    // Routines — specific routes BEFORE {id}
    Route::post('routines/bulk-store',                     [RoutineController::class, 'bulkStore']);
    Route::delete('routines/clear',                        [RoutineController::class, 'clearAll']);
    Route::delete('routines/clear-section/{sectionId}',    [RoutineController::class, 'clearSection']);
    Route::get('routines',                                 [RoutineController::class, 'index']);
    Route::post('routines',                                [RoutineController::class, 'store']);
    Route::get('routines/{id}',                            [RoutineController::class, 'show']);
    Route::put('routines/{id}',                            [RoutineController::class, 'update']);
    Route::delete('routines/{id}',                         [RoutineController::class, 'destroy']);
    Route::post('routines/{id}/restore',                   [RoutineController::class, 'restore']);
    Route::delete('routines/{id}/force',                   [RoutineController::class, 'forceDelete']);
});
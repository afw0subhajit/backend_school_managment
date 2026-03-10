<?php

namespace App\Http\Controllers;

use App\Models\Routine;
use App\Http\Resources\RoutineResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoutineController extends Controller
{
    // GET /api/routines
    // Optional filters: ?section_id=x  ?class_id=x  ?teacher_id=x  ?day=Monday
    public function index(Request $request)
    {
        $query = Routine::query();

        if ($request->has('section_id'))  $query->where('section_id',  $request->section_id);
        if ($request->has('class_id'))    $query->where('class_id',    $request->class_id);
        if ($request->has('teacher_id'))  $query->where('teacher_id',  $request->teacher_id);
        if ($request->has('day'))         $query->where('day',         $request->day);

        return RoutineResource::collection($query->get());
    }

    // GET /api/routines/{id}
    public function show(string $id)
    {
        return new RoutineResource(Routine::findOrFail($id));
    }

    // POST /api/routines  — single entry
    public function store(Request $request)
    {
        $data = $request->validate([
            'teacherId' => 'required|integer|exists:teachers,id',
            'subjectId' => 'required|integer|exists:subjects,id',
            'classId'   => 'required|integer|exists:classes,id',
            'sectionId' => 'required|integer|exists:sections,id',
            'periodId'  => 'required|integer|exists:periods,id',
            'day'       => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
        ]);

        // Use withTrashed() so we see ALL rows including soft-deleted ones.
        // The DB unique constraint fires on ALL rows, so we must check/clean them too.

        // Check teacher double-booking (hard block — teacher physically can't be in two places)
        $teacherConflict = Routine::withTrashed()
            ->where('teacher_id', $data['teacherId'])
            ->where('day',        $data['day'])
            ->where('period_id',  $data['periodId'])
            ->whereNull('deleted_at')  // only active entries block teacher
            ->exists();

        if ($teacherConflict) {
            return response()->json([
                'message' => 'Teacher is already assigned to another class at this slot.'
            ], 422);
        }

        // Section slot — forceDelete ANY existing row (active OR soft-deleted)
        // because the DB unique constraint sees all rows regardless of deleted_at
        Routine::withTrashed()
            ->where('section_id', $data['sectionId'])
            ->where('day',        $data['day'])
            ->where('period_id',  $data['periodId'])
            ->forceDelete();

        $routine = Routine::create([
            'teacher_id' => $data['teacherId'],
            'subject_id' => $data['subjectId'],
            'class_id'   => $data['classId'],
            'section_id' => $data['sectionId'],
            'period_id'  => $data['periodId'],
            'day'        => $data['day'],
        ]);

        return new RoutineResource($routine);
    }

    // PUT /api/routines/{id}
    public function update(Request $request, string $id)
    {
        $routine = Routine::findOrFail($id);

        $data = $request->validate([
            'teacherId' => 'required|integer|exists:teachers,id',
            'subjectId' => 'required|integer|exists:subjects,id',
            'classId'   => 'required|integer|exists:classes,id',
            'sectionId' => 'required|integer|exists:sections,id',
            'periodId'  => 'required|integer|exists:periods,id',
            'day'       => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
        ]);

        // Teacher conflict — exclude current routine, check withTrashed for active rows
        $teacherConflict = Routine::withTrashed()
            ->where('teacher_id', $data['teacherId'])
            ->where('day',        $data['day'])
            ->where('period_id',  $data['periodId'])
            ->where('id',        '!=', $id)
            ->whereNull('deleted_at')
            ->exists();

        if ($teacherConflict) {
            return response()->json([
                'message' => 'Teacher is already assigned to another class at this slot.'
            ], 422);
        }

        // Section slot — forceDelete ALL rows (including soft-deleted) except current
        Routine::withTrashed()
            ->where('section_id', $data['sectionId'])
            ->where('day',        $data['day'])
            ->where('period_id',  $data['periodId'])
            ->where('id',        '!=', $id)
            ->forceDelete();

        $routine->update([
            'teacher_id' => $data['teacherId'],
            'subject_id' => $data['subjectId'],
            'class_id'   => $data['classId'],
            'section_id' => $data['sectionId'],
            'period_id'  => $data['periodId'],
            'day'        => $data['day'],
        ]);

        return new RoutineResource($routine);
    }

    // DELETE /api/routines/{id}  — soft delete
    public function destroy(string $id)
    {
        Routine::findOrFail($id)->delete();
        return response()->json(['message' => 'Routine deleted'], 200);
    }

    // POST /api/routines/{id}/restore
    public function restore(string $id)
    {
        $routine = Routine::withTrashed()->findOrFail($id);
        $routine->restore();
        return new RoutineResource($routine);
    }

    // DELETE /api/routines/{id}/force
    public function forceDelete(string $id)
    {
        Routine::withTrashed()->findOrFail($id)->forceDelete();
        return response()->json(['message' => 'Routine permanently deleted'], 200);
    }

    // ── Bulk operations ────────────────────────────────────

    // POST /api/routines/bulk-store
    // Used by Auto-Schedule: insert all generated routines at once
    public function bulkStore(Request $request)
    {
        $request->validate([
            'routines'               => 'required|array|min:1',
            'routines.*.teacherId'   => 'required|integer|exists:teachers,id',
            'routines.*.subjectId'   => 'required|integer|exists:subjects,id',
            'routines.*.classId'     => 'required|integer|exists:classes,id',
            'routines.*.sectionId'   => 'required|integer|exists:sections,id',
            'routines.*.periodId'    => 'required|integer|exists:periods,id',
            'routines.*.day'         => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'clearSectionIds'        => 'nullable|array',   // optional: clear these sections first
            'clearSectionIds.*'      => 'integer|exists:sections,id',
            'clearAll'               => 'nullable|boolean', // optional: wipe entire timetable first
        ]);

        $routines        = $request->input('routines');
        $clearSectionIds = $request->input('clearSectionIds', []);
        $clearAll        = $request->boolean('clearAll', false);

        DB::transaction(function () use ($routines, $clearSectionIds, $clearAll) {
            if ($clearAll) {
                Routine::truncate();
            } elseif (!empty($clearSectionIds)) {
                Routine::withTrashed()->whereIn('section_id', $clearSectionIds)->forceDelete();
            }

            $rows = array_map(fn($r) => [
                'teacher_id' => $r['teacherId'],
                'subject_id' => $r['subjectId'],
                'class_id'   => $r['classId'],
                'section_id' => $r['sectionId'],
                'period_id'  => $r['periodId'],
                'day'        => $r['day'],
                'created_at' => now(),
                'updated_at' => now(),
            ], $routines);

            // Insert in chunks to avoid hitting MySQL max_allowed_packet
            foreach (array_chunk($rows, 100) as $chunk) {
                Routine::insert($chunk);
            }
        });

        return response()->json([
            'message' => count($routines) . ' routines saved.',
            'count'   => count($routines),
        ], 201);
    }

    // DELETE /api/routines/clear
    // Wipe all routines (Format All button)
    public function clearAll()
    {
        $count = Routine::count();
        Routine::forceDelete();
        return response()->json([
            'message' => "Cleared {$count} routines.",
            'count'   => $count,
        ], 200);
    }

    // DELETE /api/routines/clear-section/{sectionId}
    // Wipe routines for one section only
    public function clearSection(string $sectionId)
    {
        $count = Routine::where('section_id', $sectionId)->forceDelete();
        return response()->json([
            'message' => "Cleared {$count} routines for section.",
            'count'   => $count,
        ], 200);
    }
}
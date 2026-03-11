<?php

namespace App\Http\Controllers;

use App\Models\Routine;
use App\Http\Resources\RoutineResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoutineController extends BaseController
{
    // GET /api/routines
    public function index(Request $request)
    {
        $schoolId = $this->schoolId($request);
        $query = Routine::where('school_id', $schoolId);

        if ($request->has('section_id'))  $query->where('section_id',  $request->section_id);
        if ($request->has('class_id'))    $query->where('class_id',    $request->class_id);
        if ($request->has('teacher_id'))  $query->where('teacher_id',  $request->teacher_id);
        if ($request->has('day'))         $query->where('day',         $request->day);

        return RoutineResource::collection($query->get());
    }

    // GET /api/routines/{id}
    public function show(Request $request, string $id)
    {
        $routine = Routine::where('school_id', $this->schoolId($request))->findOrFail($id);
        return new RoutineResource($routine);
    }

    // POST /api/routines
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

        $sid = $this->schoolId($request);

        // Teacher double-booking check — scoped to school
        $teacherConflict = Routine::withTrashed()
            ->where('school_id',  $sid)
            ->where('teacher_id', $data['teacherId'])
            ->where('day',        $data['day'])
            ->where('period_id',  $data['periodId'])
            ->whereNull('deleted_at')
            ->exists();

        if ($teacherConflict) {
            return response()->json(['message' => 'Teacher is already assigned to another class at this slot.'], 422);
        }

        // Clear existing section slot (including soft-deleted) — scoped to school
        Routine::withTrashed()
            ->where('school_id',  $sid)
            ->where('section_id', $data['sectionId'])
            ->where('day',        $data['day'])
            ->where('period_id',  $data['periodId'])
            ->forceDelete();

        $routine = Routine::create([
            'school_id'  => $sid,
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
        $sid     = $this->schoolId($request);
        $routine = Routine::where('school_id', $sid)->findOrFail($id);

        $data = $request->validate([
            'teacherId' => 'required|integer|exists:teachers,id',
            'subjectId' => 'required|integer|exists:subjects,id',
            'classId'   => 'required|integer|exists:classes,id',
            'sectionId' => 'required|integer|exists:sections,id',
            'periodId'  => 'required|integer|exists:periods,id',
            'day'       => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
        ]);

        $teacherConflict = Routine::withTrashed()
            ->where('school_id',  $sid)
            ->where('teacher_id', $data['teacherId'])
            ->where('day',        $data['day'])
            ->where('period_id',  $data['periodId'])
            ->where('id', '!=',   $id)
            ->whereNull('deleted_at')
            ->exists();

        if ($teacherConflict) {
            return response()->json(['message' => 'Teacher is already assigned to another class at this slot.'], 422);
        }

        Routine::withTrashed()
            ->where('school_id',  $sid)
            ->where('section_id', $data['sectionId'])
            ->where('day',        $data['day'])
            ->where('period_id',  $data['periodId'])
            ->where('id', '!=',   $id)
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

    // DELETE /api/routines/{id}
    public function destroy(Request $request, string $id)
    {
        Routine::where('school_id', $this->schoolId($request))->findOrFail($id)->delete();
        return response()->json(['message' => 'Routine deleted'], 200);
    }

    // POST /api/routines/{id}/restore
    public function restore(Request $request, string $id)
    {
        $routine = Routine::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id);
        $routine->restore();
        return new RoutineResource($routine);
    }

    // DELETE /api/routines/{id}/force
    public function forceDelete(Request $request, string $id)
    {
        Routine::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id)->forceDelete();
        return response()->json(['message' => 'Routine permanently deleted'], 200);
    }

    // POST /api/routines/bulk-store
    public function bulkStore(Request $request)
    {
        $sid = $this->schoolId($request);

        $request->validate([
            'routines'             => 'required|array|min:1',
            'routines.*.teacherId' => 'required|integer|exists:teachers,id',
            'routines.*.subjectId' => 'required|integer|exists:subjects,id',
            'routines.*.classId'   => 'required|integer|exists:classes,id',
            'routines.*.sectionId' => 'required|integer|exists:sections,id',
            'routines.*.periodId'  => 'required|integer|exists:periods,id',
            'routines.*.day'       => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'clearSectionIds'      => 'nullable|array',
            'clearSectionIds.*'    => 'integer|exists:sections,id',
            'clearAll'             => 'nullable|boolean',
        ]);

        $routines        = $request->input('routines');
        $clearSectionIds = $request->input('clearSectionIds', []);
        $clearAll        = $request->boolean('clearAll', false);
        $skipped         = [];

        DB::transaction(function () use ($routines, $clearSectionIds, $clearAll, $sid, &$skipped) {
            // Clear scope — always scoped to school
            if ($clearAll) {
                Routine::withTrashed()->where('school_id', $sid)->forceDelete();
            } elseif (!empty($clearSectionIds)) {
                Routine::withTrashed()
                    ->where('school_id', $sid)
                    ->whereIn('section_id', $clearSectionIds)
                    ->forceDelete();
            }

            foreach (array_chunk($routines, 100) as $chunk) {
                $rows = [];
                foreach ($chunk as $r) {
                    // Skip if teacher already busy (scoped to school)
                    $busy = Routine::where('school_id',  $sid)
                                   ->where('teacher_id', $r['teacherId'])
                                   ->where('day',        $r['day'])
                                   ->where('period_id',  $r['periodId'])
                                   ->exists();
                    if ($busy) {
                        $skipped[] = $r;
                        continue;
                    }

                    // Remove any existing section slot first
                    Routine::withTrashed()
                           ->where('school_id',  $sid)
                           ->where('section_id', $r['sectionId'])
                           ->where('day',        $r['day'])
                           ->where('period_id',  $r['periodId'])
                           ->forceDelete();

                    $rows[] = [
                        'school_id'  => $sid,
                        'teacher_id' => $r['teacherId'],
                        'subject_id' => $r['subjectId'],
                        'class_id'   => $r['classId'],
                        'section_id' => $r['sectionId'],
                        'period_id'  => $r['periodId'],
                        'day'        => $r['day'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (!empty($rows)) {
                    Routine::insert($rows);
                }
            }
        });

        $saved = count($routines) - count($skipped);
        return response()->json([
            'message' => "{$saved} routines saved, " . count($skipped) . " skipped.",
            'count'   => $saved,
            'skipped' => $skipped,
        ], 201);
    }

    // DELETE /api/routines/clear
    public function clearAll(Request $request)
    {
        $sid   = $this->schoolId($request);
        $count = Routine::withTrashed()->where('school_id', $sid)->count();
        Routine::withTrashed()->where('school_id', $sid)->forceDelete();
        return response()->json(['message' => "Cleared {$count} routines.", 'count' => $count]);
    }

    // DELETE /api/routines/clear-section/{sectionId}
    public function clearSection(Request $request, string $sectionId)
    {
        $sid   = $this->schoolId($request);
        $count = Routine::withTrashed()
                        ->where('school_id',  $sid)
                        ->where('section_id', $sectionId)
                        ->forceDelete();
        return response()->json(['message' => "Cleared {$count} routines for section.", 'count' => $count]);
    }
}
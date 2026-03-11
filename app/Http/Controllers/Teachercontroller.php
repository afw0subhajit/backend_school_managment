<?php

namespace App\Http\Controllers;

use App\Models\Teacher;
use App\Http\Resources\TeacherResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherController extends BaseController
{
    // GET /api/teachers
    public function index(Request $request)
    {
        $teachers = Teacher::with('subjects')
            ->where('school_id', $this->schoolId($request))
            ->orderBy('name')
            ->get();
        return TeacherResource::collection($teachers);
    }

    // GET /api/teachers/{id}
    public function show(Request $request, string $id)
    {
        $teacher = Teacher::with('subjects')
            ->where('school_id', $this->schoolId($request))
            ->findOrFail($id);
        return new TeacherResource($teacher);
    }

    // POST /api/teachers
    public function store(Request $request)
    {
        $schoolId = $this->schoolId($request);

        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'email'        => [
                'nullable', 'email', 'max:150',
                Rule::unique('teachers', 'email')
                    ->where('school_id', $schoolId)
                    ->whereNull('deleted_at'),
            ],
            'subjectIds'   => 'nullable|array',
            'subjectIds.*' => 'integer|exists:subjects,id',
        ]);

        $teacher = Teacher::create([
            'school_id' => $schoolId,
            'name'      => $data['name'],
            'email'     => $data['email'] ?? null,
        ]);

        if (!empty($data['subjectIds'])) {
            $teacher->subjects()->sync($data['subjectIds']);
        }

        return new TeacherResource($teacher->load('subjects'));
    }

    // PUT /api/teachers/{id}
    public function update(Request $request, string $id)
    {
        $schoolId = $this->schoolId($request);
        $teacher  = Teacher::where('school_id', $schoolId)->findOrFail($id);

        $data = $request->validate([
            'name'         => 'sometimes|required|string|max:100',
            'email'        => [
                'sometimes', 'nullable', 'email', 'max:150',
                Rule::unique('teachers', 'email')
                    ->where('school_id', $schoolId)
                    ->whereNull('deleted_at')
                    ->ignore($id),
            ],
            'subjectIds'   => 'sometimes|array',
            'subjectIds.*' => 'integer|exists:subjects,id',
        ]);

        $teacher->update(array_filter([
            'name'  => $data['name']  ?? null,
            'email' => array_key_exists('email', $data) ? $data['email'] : null,
        ], fn($v) => $v !== null));

        if (array_key_exists('subjectIds', $data)) {
            $teacher->subjects()->sync($data['subjectIds']);
        }

        return new TeacherResource($teacher->load('subjects'));
    }

    // DELETE /api/teachers/{id}  — soft delete
    public function destroy(Request $request, string $id)
    {
        $teacher = Teacher::where('school_id', $this->schoolId($request))->findOrFail($id);

        if ($teacher->routines()->exists()) {
            return response()->json([
                'message' => 'Cannot delete teacher with active timetable entries. Remove their routines first.',
            ], 422);
        }

        $teacher->delete();
        return response()->json(['message' => 'Teacher deleted'], 200);
    }

    // POST /api/teachers/{id}/restore
    public function restore(Request $request, string $id)
    {
        $teacher = Teacher::withTrashed()
            ->where('school_id', $this->schoolId($request))
            ->findOrFail($id);
        $teacher->restore();
        return new TeacherResource($teacher->load('subjects'));
    }

    // DELETE /api/teachers/{id}/force
    public function forceDelete(Request $request, string $id)
    {
        $teacher = Teacher::withTrashed()
            ->where('school_id', $this->schoolId($request))
            ->findOrFail($id);
        $teacher->subjects()->detach();
        $teacher->forceDelete();
        return response()->json(['message' => 'Teacher permanently deleted'], 200);
    }
}
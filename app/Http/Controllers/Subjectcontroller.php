<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Http\Resources\SubjectResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    // GET /api/subjects
    public function index()
    {
        return SubjectResource::collection(Subject::orderBy('name')->get());
    }

    // GET /api/subjects/{id}
    public function show(string $id)
    {
        return new SubjectResource(Subject::findOrFail($id));
    }

    // POST /api/subjects
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => 'required|string|max:100|unique:subjects,name',
            'code'  => 'nullable|string|max:10',
            'color' => 'nullable|string|max:7',
        ]);

        $subject = Subject::create([
            'name'  => $data['name'],
            'code'  => $data['code']  ?? null,
            'color' => $data['color'] ?? '#6366f1',
        ]);

        return new SubjectResource($subject);
    }

    // PUT /api/subjects/{id}
    public function update(Request $request, string $id)
    {
        $subject = Subject::findOrFail($id);

        $data = $request->validate([
            'name'  => ['sometimes', 'required', 'string', 'max:100', Rule::unique('subjects', 'name')->ignore($id)],
            'code'  => 'sometimes|nullable|string|max:10',
            'color' => 'sometimes|nullable|string|max:7',
        ]);

        $subject->update($data);

        return new SubjectResource($subject);
    }

    // DELETE /api/subjects/{id}  — soft delete
    public function destroy(string $id)
    {
        $subject = Subject::findOrFail($id);

        if ($subject->routines()->exists()) {
            return response()->json([
                'message' => 'Cannot delete subject with active timetable entries.'
            ], 422);
        }

        $subject->delete();
        return response()->json(['message' => 'Subject deleted'], 200);
    }

    // POST /api/subjects/{id}/restore
    public function restore(string $id)
    {
        $subject = Subject::withTrashed()->findOrFail($id);
        $subject->restore();
        return new SubjectResource($subject);
    }

    // DELETE /api/subjects/{id}/force
    public function forceDelete(string $id)
    {
        $subject = Subject::withTrashed()->findOrFail($id);
        $subject->teachers()->detach();
        $subject->forceDelete();
        return response()->json(['message' => 'Subject permanently deleted'], 200);
    }
}
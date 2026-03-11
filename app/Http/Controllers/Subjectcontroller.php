<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Http\Resources\SubjectResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends BaseController
{
    public function index(Request $request)
    {
        $schoolId = $this->schoolId($request);
        return SubjectResource::collection(
            Subject::where('school_id', $schoolId)->orderBy('name')->get()
        );
    }

    public function show(Request $request, string $id)
    {
        $subject = Subject::where('school_id', $this->schoolId($request))->findOrFail($id);
        return new SubjectResource($subject);
    }

    public function store(Request $request)
    {
        $schoolId = $this->schoolId($request);
        $data = $request->validate([
            'name'  => ['required','string','max:100',
                        Rule::unique('subjects','name')->where('school_id',$schoolId)->whereNull('deleted_at')],
            'code'  => 'nullable|string|max:10',
            'color' => 'nullable|string|max:7',
        ]);
        $subject = Subject::create([
            'school_id' => $schoolId,
            'name'  => $data['name'],
            'code'  => $data['code']  ?? null,
            'color' => $data['color'] ?? '#6366f1',
        ]);
        return new SubjectResource($subject);
    }

    public function update(Request $request, string $id)
    {
        $schoolId = $this->schoolId($request);
        $subject  = Subject::where('school_id', $schoolId)->findOrFail($id);
        $data = $request->validate([
            'name'  => ['sometimes','required','string','max:100',
                        Rule::unique('subjects','name')->where('school_id',$schoolId)->whereNull('deleted_at')->ignore($id)],
            'code'  => 'sometimes|nullable|string|max:10',
            'color' => 'sometimes|nullable|string|max:7',
        ]);
        $subject->update($data);
        return new SubjectResource($subject);
    }

    public function destroy(Request $request, string $id)
    {
        $subject = Subject::where('school_id', $this->schoolId($request))->findOrFail($id);
        if ($subject->routines()->exists()) {
            return response()->json(['message' => 'Cannot delete subject with active timetable entries.'], 422);
        }
        $subject->delete();
        return response()->json(['message' => 'Subject deleted'], 200);
    }

    public function restore(Request $request, string $id)
    {
        $subject = Subject::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id);
        $subject->restore();
        return new SubjectResource($subject);
    }

    public function forceDelete(Request $request, string $id)
    {
        $subject = Subject::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id);
        $subject->teachers()->detach();
        $subject->forceDelete();
        return response()->json(['message' => 'Subject permanently deleted'], 200);
    }
}
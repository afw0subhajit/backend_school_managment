<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Http\Resources\SectionResource;
use Illuminate\Http\Request;

class SectionController extends BaseController
{
    public function index(Request $request)
    {
        $schoolId = $this->schoolId($request);
        $query = Section::where('school_id', $schoolId);

        if ($request->has('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        return SectionResource::collection($query->orderBy('name')->get());
    }

    public function show(Request $request, string $id)
    {
        $section = Section::where('school_id', $this->schoolId($request))->findOrFail($id);
        return new SectionResource($section);
    }

    public function store(Request $request)
    {
        $schoolId = $this->schoolId($request);
        $data = $request->validate([
            'classId' => 'required|integer|exists:classes,id',
            'name'    => 'required|string|max:50',
        ]);

        // Unique name within the same class+school
        $exists = Section::where('school_id', $schoolId)
                         ->where('class_id',  $data['classId'])
                         ->where('name',      $data['name'])
                         ->whereNull('deleted_at')
                         ->exists();
        if ($exists) {
            return response()->json(['message' => 'A section with this name already exists in the class.'], 422);
        }

        $section = Section::create([
            'school_id' => $schoolId,
            'class_id'  => $data['classId'],
            'name'      => $data['name'],
        ]);
        return new SectionResource($section);
    }

    public function update(Request $request, string $id)
    {
        $section = Section::where('school_id', $this->schoolId($request))->findOrFail($id);
        $data = $request->validate(['name' => 'required|string|max:50']);
        $section->update(['name' => $data['name']]);
        return new SectionResource($section);
    }

    public function destroy(Request $request, string $id)
    {
        Section::where('school_id', $this->schoolId($request))->findOrFail($id)->delete();
        return response()->json(['message' => 'Section deleted'], 200);
    }

    public function restore(Request $request, string $id)
    {
        $section = Section::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id);
        $section->restore();
        return new SectionResource($section);
    }

    public function forceDelete(Request $request, string $id)
    {
        Section::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id)->forceDelete();
        return response()->json(['message' => 'Section permanently deleted'], 200);
    }
}
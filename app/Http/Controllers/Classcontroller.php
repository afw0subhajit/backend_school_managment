<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Http\Resources\SchoolClassResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassController extends BaseController
{
    public function index(Request $request)
    {
        $schoolId = $this->schoolId($request);
        return SchoolClassResource::collection(
            SchoolClass::where('school_id', $schoolId)->orderBy('name')->get()
        );
    }

    public function show(Request $request, string $id)
    {
        $class = SchoolClass::where('school_id', $this->schoolId($request))->findOrFail($id);
        return new SchoolClassResource($class);
    }

    public function store(Request $request)
    {
        $schoolId = $this->schoolId($request);
        $data = $request->validate([
            'name' => ['required','string','max:50',
                       Rule::unique('classes','name')->where('school_id',$schoolId)->whereNull('deleted_at')],
        ]);
        $class = SchoolClass::create(['school_id' => $schoolId, 'name' => $data['name']]);
        return new SchoolClassResource($class);
    }

    public function update(Request $request, string $id)
    {
        $schoolId = $this->schoolId($request);
        $class    = SchoolClass::where('school_id', $schoolId)->findOrFail($id);
        $data = $request->validate([
            'name' => ['required','string','max:50',
                       Rule::unique('classes','name')->where('school_id',$schoolId)->whereNull('deleted_at')->ignore($id)],
        ]);
        $class->update($data);
        return new SchoolClassResource($class);
    }

    public function destroy(Request $request, string $id)
    {
        SchoolClass::where('school_id', $this->schoolId($request))->findOrFail($id)->delete();
        return response()->json(['message' => 'Class deleted'], 200);
    }

    public function restore(Request $request, string $id)
    {
        $class = SchoolClass::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id);
        $class->restore();
        return new SchoolClassResource($class);
    }

    public function forceDelete(Request $request, string $id)
    {
        SchoolClass::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id)->forceDelete();
        return response()->json(['message' => 'Class permanently deleted'], 200);
    }
}
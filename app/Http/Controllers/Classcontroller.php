<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Http\Resources\SchoolClassResource;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    // GET /api/classes
    public function index()
    {
        return SchoolClassResource::collection(SchoolClass::orderBy('name')->get());
    }

    // GET /api/classes/{id}
    public function show(string $id)
    {
        return new SchoolClassResource(SchoolClass::findOrFail($id));
    }

    // POST /api/classes
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50|unique:classes,name',
        ]);

        $class = SchoolClass::create([
            'name' => $data['name'],
        ]);

        return new SchoolClassResource($class);
    }

    // PUT /api/classes/{id}
    public function update(Request $request, string $id)
    {
        $class = SchoolClass::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:50|unique:classes,name,' . $id,
        ]);

        $class->update($data);

        return new SchoolClassResource($class);
    }

    // DELETE /api/classes/{id}  — soft delete
    public function destroy(string $id)
    {
        SchoolClass::findOrFail($id)->delete();
        return response()->json(['message' => 'Class deleted'], 200);
    }

    // POST /api/classes/{id}/restore
    public function restore(string $id)
    {
        $class = SchoolClass::withTrashed()->findOrFail($id);
        $class->restore();
        return new SchoolClassResource($class);
    }

    // DELETE /api/classes/{id}/force
    public function forceDelete(string $id)
    {
        SchoolClass::withTrashed()->findOrFail($id)->forceDelete();
        return response()->json(['message' => 'Class permanently deleted'], 200);
    }
}
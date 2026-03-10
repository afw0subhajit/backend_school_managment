<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Http\Resources\SectionResource;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    // GET /api/sections
    // Optional: GET /api/sections?class_id=xxx
    public function index(Request $request)
    {
        $query = Section::query();

        if ($request->has('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        return SectionResource::collection($query->orderBy('name')->get());
    }

    // GET /api/sections/{id}
    public function show(string $id)
    {
        return new SectionResource(Section::findOrFail($id));
    }

    // POST /api/sections
    public function store(Request $request)
    {
        $data = $request->validate([
            'classId' => 'required|integer|exists:classes,id',
            'name'    => 'required|string|max:50',
        ]);

        // Section name must be unique within the same class
        $exists = Section::where('class_id', $data['classId'])
                         ->where('name', $data['name'])
                         ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'A section with this name already exists in the class.'
            ], 422);
        }

        $section = Section::create([
            'class_id' => $data['classId'],
            'name'     => $data['name'],
        ]);

        return new SectionResource($section);
    }

    // PUT /api/sections/{id}
    public function update(Request $request, string $id)
    {
        $section = Section::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:50',
        ]);

        $section->update(['name' => $data['name']]);

        return new SectionResource($section);
    }

    // DELETE /api/sections/{id}
    // Cascade: routines deleted via DB ON DELETE CASCADE
    public function destroy(string $id)
    {
        Section::findOrFail($id)->delete();
        return response()->json(['message' => 'Section deleted'], 200);
    }
}
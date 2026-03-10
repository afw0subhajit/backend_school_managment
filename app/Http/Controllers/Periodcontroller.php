<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Http\Resources\PeriodResource;
use Illuminate\Http\Request;

class PeriodController extends Controller
{
    // GET /api/periods
    public function index()
    {
        return PeriodResource::collection(Period::orderBy('number')->get());
    }

    // GET /api/periods/{id}
    public function show(string $id)
    {
        return new PeriodResource(Period::findOrFail($id));
    }

    // POST /api/periods
    public function store(Request $request)
    {
        $data = $request->validate([
            'number' => 'required|integer|min:1|unique:periods,number',
            'label'  => 'nullable|string|max:50',
            'start'  => 'required|date_format:H:i',
            'end'    => 'required|date_format:H:i|after:start',
        ]);

        $period = Period::create([
            'number'     => $data['number'],
            'label'      => $data['label'] ?? null,
            'start_time' => $data['start'],
            'end_time'   => $data['end'],
        ]);

        return new PeriodResource($period);
    }

    // PUT /api/periods/{id}
    public function update(Request $request, string $id)
    {
        $period = Period::findOrFail($id);

        $data = $request->validate([
            'number' => 'sometimes|required|integer|min:1|unique:periods,number,' . $id,
            'label'  => 'sometimes|nullable|string|max:50',
            'start'  => 'sometimes|required|date_format:H:i',
            'end'    => 'sometimes|required|date_format:H:i',
        ]);

        $period->update([
            'number'     => $data['number']     ?? $period->number,
            'label'      => $data['label']      ?? $period->label,
            'start_time' => $data['start']      ?? $period->start_time,
            'end_time'   => $data['end']        ?? $period->end_time,
        ]);

        return new PeriodResource($period);
    }

    // DELETE /api/periods/{id}  — soft delete
    public function destroy(string $id)
    {
        $period = Period::findOrFail($id);

        if ($period->routines()->exists()) {
            return response()->json([
                'message' => 'Cannot delete period with active timetable entries.'
            ], 422);
        }

        $period->delete();
        return response()->json(['message' => 'Period deleted'], 200);
    }

    // POST /api/periods/{id}/restore
    public function restore(string $id)
    {
        $period = Period::withTrashed()->findOrFail($id);
        $period->restore();
        return new PeriodResource($period);
    }

    // DELETE /api/periods/{id}/force
    public function forceDelete(string $id)
    {
        Period::withTrashed()->findOrFail($id)->forceDelete();
        return response()->json(['message' => 'Period permanently deleted'], 200);
    }
}
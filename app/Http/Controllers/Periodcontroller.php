<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Http\Resources\PeriodResource;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PeriodController extends BaseController
{
    public function index(Request $request)
    {
        $schoolId = $this->schoolId($request);
        return PeriodResource::collection(
            Period::where('school_id', $schoolId)->orderBy('number')->get()
        );
    }

    public function show(Request $request, string $id)
    {
        $period = Period::where('school_id', $this->schoolId($request))->findOrFail($id);
        return new PeriodResource($period);
    }

    public function store(Request $request)
    {
        $schoolId = $this->schoolId($request);
        $data = $request->validate([
            'number' => ['required','integer','min:1',
                         Rule::unique('periods','number')->where('school_id',$schoolId)->whereNull('deleted_at')],
            'label'  => 'nullable|string|max:50',
            'start'  => 'required|date_format:H:i',
            'end'    => 'required|date_format:H:i|after:start',
        ]);
        $period = Period::create([
            'school_id' => $schoolId,
            'number'    => $data['number'],
            'label'     => $data['label'] ?? null,
            'start'     => $data['start'],
            'end'       => $data['end'],
        ]);
        return new PeriodResource($period);
    }

    public function update(Request $request, string $id)
    {
        $schoolId = $this->schoolId($request);
        $period   = Period::where('school_id', $schoolId)->findOrFail($id);
        $data = $request->validate([
            'number' => ['sometimes','required','integer','min:1',
                         Rule::unique('periods','number')->where('school_id',$schoolId)->whereNull('deleted_at')->ignore($id)],
            'label'  => 'sometimes|nullable|string|max:50',
            'start'  => 'sometimes|required|date_format:H:i',
            'end'    => 'sometimes|required|date_format:H:i',
        ]);
        $period->update([
            'number' => $data['number'] ?? $period->number,
            'label'  => $data['label']  ?? $period->label,
            'start'  => $data['start']  ?? $period->start,
            'end'    => $data['end']    ?? $period->end,
        ]);
        return new PeriodResource($period);
    }

    public function destroy(Request $request, string $id)
    {
        $period = Period::where('school_id', $this->schoolId($request))->findOrFail($id);
        if ($period->routines()->exists()) {
            return response()->json(['message' => 'Cannot delete period with active timetable entries.'], 422);
        }
        $period->delete();
        return response()->json(['message' => 'Period deleted'], 200);
    }

    public function restore(Request $request, string $id)
    {
        $period = Period::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id);
        $period->restore();
        return new PeriodResource($period);
    }

    public function forceDelete(Request $request, string $id)
    {
        Period::withTrashed()->where('school_id', $this->schoolId($request))->findOrFail($id)->forceDelete();
        return response()->json(['message' => 'Period permanently deleted'], 200);
    }
}
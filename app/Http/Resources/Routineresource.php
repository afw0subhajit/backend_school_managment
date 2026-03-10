<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class RoutineResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'        => $this->id,
            'teacherId' => $this->teacher_id,
            'subjectId' => $this->subject_id,
            'classId'   => $this->class_id,
            'sectionId' => $this->section_id,
            'periodId'  => $this->period_id,
            'day'       => $this->day,
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
        ];
    }
}
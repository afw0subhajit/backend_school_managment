<?php namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'        => $this->id,
            'number'    => $this->number,
            'label'     => $this->label,
            'start'     => $this->start_time,
            'end'       => $this->end_time,
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
        ];
    }
}
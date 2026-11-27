<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'job_id' => $this->job_id,
            'title' => $this->title,
            'company' => $this->company,
            'job_url' => $this->job_url,
            'platform' => $this->platform,
            'location' => $this->location,
            'package' => $this->package,
            'recruiter' => ['name' => $this->recruiter_name, 'email' => $this->recruiter_email],
            'status' => $this->status,
            'applied_at' => $this->applied_at,
            'follow_up_at' => $this->follow_up_at,
            'notes' => $this->notes,
            'resume' => $this->whenLoaded('resume', fn () => [
                'id' => $this->resume?->id,
                'name' => $this->resume?->name,
            ]),
            'cover_letter' => $this->whenLoaded('coverLetter', fn () => [
                'id' => $this->coverLetter?->id,
                'name' => $this->coverLetter?->name,
            ]),
            'status_history' => $this->whenLoaded('statusHistory'),
            'interviews' => $this->whenLoaded('interviews'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

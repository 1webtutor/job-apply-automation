<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'company' => $this->company,
            'url' => $this->url,
            'platform' => $this->platform,
            'location' => $this->location,
            'package' => $this->package,
            'recruiter_name' => $this->recruiter_name,
            'recruiter_email' => $this->recruiter_email,
            'description' => $this->description,
            'tags' => $this->tags,
            'saved_at' => $this->saved_at,
            'created_at' => $this->created_at,
        ];
    }
}

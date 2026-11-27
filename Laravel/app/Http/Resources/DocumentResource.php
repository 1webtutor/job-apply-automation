<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'category' => $this->category,
            'name' => $this->name,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'version' => $this->version,
            'tags' => $this->tags,
            'preview_count' => $this->preview_count,
            'download_count' => $this->download_count,
            'created_at' => $this->created_at,
            'download_url' => route('api.v1.documents.download', $this->id),
        ];
    }
}

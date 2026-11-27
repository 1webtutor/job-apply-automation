<?php

namespace App\Http\Requests;

use App\Models\Application;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $organizationId = app(TenantContext::class)->id();

        return [
            'resume_document_id' => ['sometimes', 'nullable', Rule::exists('documents', 'id')
                ->where('organization_id', $organizationId)->where('kind', 'resume')],
            'cover_letter_document_id' => ['sometimes', 'nullable', Rule::exists('documents', 'id')
                ->where('organization_id', $organizationId)->where('kind', 'cover_letter')],
            'title' => ['sometimes', 'string', 'max:255'],
            'company' => ['sometimes', 'string', 'max:255'],
            'job_url' => ['sometimes', 'url', 'max:2048'],
            'platform' => ['nullable', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:255'],
            'package' => ['nullable', 'string', 'max:100'],
            'recruiter_name' => ['nullable', 'string', 'max:255'],
            'recruiter_email' => ['nullable', 'email', 'max:255'],
            'status' => ['sometimes', Rule::in(Application::STATUSES)],
            'applied_at' => ['nullable', 'date'],
            'follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'status_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

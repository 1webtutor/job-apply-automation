<?php

namespace App\Http\Requests;

use App\Models\Application;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $organizationId = app(TenantContext::class)->id();

        return [
            'job_id' => ['nullable', Rule::exists('jobs', 'id')->where('organization_id', $organizationId)],
            'resume_document_id' => ['nullable', Rule::exists('documents', 'id')
                ->where('organization_id', $organizationId)->where('kind', 'resume')],
            'cover_letter_document_id' => ['nullable', Rule::exists('documents', 'id')
                ->where('organization_id', $organizationId)->where('kind', 'cover_letter')],
            'title' => ['required_without:job_id', 'nullable', 'string', 'max:255'],
            'company' => ['required_without:job_id', 'nullable', 'string', 'max:255'],
            'job_url' => ['required_without:job_id', 'nullable', 'url', 'max:2048'],
            'platform' => ['nullable', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:255'],
            'package' => ['nullable', 'string', 'max:100'],
            'recruiter_name' => ['nullable', 'string', 'max:255'],
            'recruiter_email' => ['nullable', 'email', 'max:255'],
            'status' => ['sometimes', Rule::in(Application::STATUSES)],
            'applied_at' => ['nullable', 'date'],
            'follow_up_at' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}

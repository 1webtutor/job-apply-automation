<?php

namespace App\Http\Requests;

use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInterviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $organizationId = app(TenantContext::class)->id();

        return [
            'application_id' => ['required', Rule::exists('applications', 'id')
                ->where('organization_id', $organizationId)],
            'starts_at' => ['required', 'date'],
            'type' => ['nullable', 'string', 'max:50'],
            'round' => ['nullable', 'string', 'max:100'],
            'interviewer' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}

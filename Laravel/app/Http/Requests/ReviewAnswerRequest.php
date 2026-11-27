<?php

namespace App\Http\Requests;

use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOrganizationAdmin(
            app(TenantContext::class)->id(),
        ) ?? false;
    }

    public function rules(): array
    {
        return ['decision' => ['required', Rule::in(['approved', 'rejected'])]];
    }
}

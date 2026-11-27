<?php

namespace App\Http\Requests;

use App\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $organizationId = app(TenantContext::class)->id();

        return [
            'file' => ['required', 'file', 'mimes:pdf,docx', 'max:20480'],
            'kind' => ['required', Rule::in(['resume', 'cover_letter', 'certificate'])],
            'category' => ['nullable', 'string', 'max:100'],
            'tags' => ['sometimes', 'array', 'max:50'],
            'tags.*' => ['string', 'max:50'],
            'parent_version_id' => ['nullable', Rule::exists('documents', 'id')
                ->where('organization_id', $organizationId)],
        ];
    }
}

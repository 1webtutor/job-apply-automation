<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCandidateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:320'],
            'phone' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:150'],
            'state' => ['nullable', 'string', 'max:150'],
            'country' => ['nullable', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:255'],
            'current_company' => ['nullable', 'string', 'max:255'],
            'total_experience_years' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'relevant_experience_years' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'current_salary' => ['nullable', 'string', 'max:100'],
            'expected_salary' => ['nullable', 'string', 'max:100'],
            'notice_period' => ['nullable', 'string', 'max:100'],
            'linkedin_url' => ['nullable', 'url', 'max:2048'],
            'github_url' => ['nullable', 'url', 'max:2048'],
            'portfolio_url' => ['nullable', 'url', 'max:2048'],
            'technical_skills' => ['sometimes', 'array', 'max:200'],
            'technical_skills.*' => ['string', 'max:100'],
            'databases' => ['sometimes', 'array', 'max:100'],
            'databases.*' => ['string', 'max:100'],
            'frameworks' => ['sometimes', 'array', 'max:100'],
            'frameworks.*' => ['string', 'max:100'],
            'cloud_technologies' => ['sometimes', 'array', 'max:100'],
            'cloud_technologies.*' => ['string', 'max:100'],
            'devops_skills' => ['sometimes', 'array', 'max:100'],
            'devops_skills.*' => ['string', 'max:100'],
            'soft_skills' => ['sometimes', 'array', 'max:100'],
            'soft_skills.*' => ['string', 'max:100'],
            'education' => ['sometimes', 'array', 'max:50'],
            'education.*' => ['array'],
            'certifications' => ['sometimes', 'array', 'max:100'],
            'certifications.*' => ['array'],
        ];
    }
}

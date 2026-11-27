<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CoverLetterTemplate;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CoverLetterController extends Controller
{
    public function index(Request $request): mixed
    {
        $isAdmin = $request->user()->isOrganizationAdmin(app(TenantContext::class)->id());

        return CoverLetterTemplate::query()
            ->when(! $isAdmin, fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('category'), fn ($query) => $query->where('category', $request->string('category')))
            ->latest()
            ->paginate(25);
    }

    public function store(Request $request): CoverLetterTemplate
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'tags' => ['sometimes', 'array', 'max:50'],
            'tags.*' => ['string', 'max:50'],
            'content' => ['required', 'string', 'max:50000'],
        ]);
        $data['user_id'] = $request->user()->id;

        return CoverLetterTemplate::query()->create($data);
    }

    public function update(Request $request, CoverLetterTemplate $template): CoverLetterTemplate
    {
        $this->authorizeOwner($request, $template);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'tags' => ['sometimes', 'array', 'max:50'],
            'tags.*' => ['string', 'max:50'],
            'content' => ['sometimes', 'required', 'string', 'max:50000'],
        ]);
        if (array_key_exists('content', $data)) {
            $data = [
                'name' => $data['name'] ?? $template->name,
                'category' => $data['category'] ?? $template->category,
                'tags' => $data['tags'] ?? $template->tags,
                'content' => $data['content'],
                'previous_version_id' => $template->id,
                'version' => $template->version + 1,
                'user_id' => $request->user()->id,
            ];

            return CoverLetterTemplate::query()->create($data);
        }
        $template->update($data);

        return $template->refresh();
    }

    public function destroy(Request $request, CoverLetterTemplate $template): Response
    {
        $this->authorizeOwner($request, $template);
        $template->delete();

        return response()->noContent();
    }

    private function authorizeOwner(Request $request, CoverLetterTemplate $template): void
    {
        abort_unless(
            $template->user_id === $request->user()->id
                || $request->user()->isOrganizationAdmin($template->organization_id),
            403,
        );
    }
}

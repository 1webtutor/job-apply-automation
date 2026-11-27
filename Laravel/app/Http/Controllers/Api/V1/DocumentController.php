<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use App\Services\Documents\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return DocumentResource::collection(
            Document::query()
                ->when($request->filled('kind'), fn ($query) => $query->where('kind', $request->string('kind')))
                ->latest()
                ->paginate(min(max($request->integer('per_page', 20), 1), 100)),
        );
    }

    public function store(
        StoreDocumentRequest $request,
        DocumentService $documents,
    ): JsonResponse {
        $data = $request->validated();

        return (new DocumentResource($documents->upload(
            $data['file'],
            $request->user(),
            $data['kind'],
            $data['parent_version_id'] ?? null,
            $data['category'] ?? null,
            $data['tags'] ?? [],
        )))->response()->setStatusCode(201);
    }

    public function download(Document $document, DocumentService $documents): StreamedResponse
    {
        abort_unless(
            $document->user_id === auth()->id()
                || auth()->user()->isOrganizationAdmin($document->organization_id),
            403,
        );

        return $documents->stream($document);
    }

    public function destroy(Document $document, DocumentService $documents): Response
    {
        abort_unless(
            $document->user_id === auth()->id()
                || auth()->user()->isOrganizationAdmin($document->organization_id),
            403,
        );
        $documents->delete($document);

        return response()->noContent();
    }
}

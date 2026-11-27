<?php

namespace App\Services\Documents;

use App\Models\Application;
use App\Models\Document;
use App\Models\User;
use App\Services\Tenancy\TenantActivity;
use App\Services\Tenancy\UsageMeter;
use App\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DocumentService
{
    public function __construct(
        private readonly UsageMeter $usage,
        private readonly TenantActivity $activity,
    ) {}

    public function upload(
        UploadedFile $file,
        User $actor,
        string $kind,
        ?int $parentVersionId = null,
        ?string $category = null,
        array $tags = [],
    ): Document {
        if (! in_array($kind, ['resume', 'cover_letter', 'certificate'], true)) {
            throw ValidationException::withMessages(['kind' => 'Unsupported document type.']);
        }

        return DB::transaction(function () use ($file, $actor, $kind, $parentVersionId, $category, $tags): Document {
            $parent = $parentVersionId
                ? Document::query()->where('kind', $kind)->findOrFail($parentVersionId)
                : null;
            $root = $parent?->parent_version_id
                ? Document::query()->findOrFail($parent->parent_version_id)
                : $parent;
            $version = $root ? $root->versions()->max('version') + 1 : 1;
            $disk = config('filesystems.default_private', 'private');
            $directory = implode('/', [
                'organizations',
                app(TenantContext::class)->id(),
                $kind,
            ]);
            $path = $file->store($directory, $disk);
            if ($path === false) {
                throw new \RuntimeException('The document could not be stored.');
            }

            try {
                $document = Document::query()->create([
                    'user_id' => $actor->id,
                    'parent_version_id' => $root?->id,
                    'kind' => $kind,
                    'category' => $category,
                    'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'original_name' => $file->getClientOriginalName(),
                    'disk' => $disk,
                    'path' => $path,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size_bytes' => $file->getSize(),
                    'version' => $version,
                    'tags' => array_values(array_unique(array_filter($tags))),
                ]);
                $this->usage->consume('resume_uploads', context: [
                    'document_id' => $document->id,
                    'kind' => $kind,
                ]);
            } catch (\Throwable $exception) {
                Storage::disk($disk)->delete($path);
                throw $exception;
            }

            $this->activity->record(
                'documents',
                'Document uploaded',
                $document,
                ['kind' => $kind, 'version' => $version],
            );

            return $document;
        });
    }

    public function stream(Document $document): StreamedResponse
    {
        $document->increment('download_count');
        $this->activity->record('documents', 'Document downloaded', $document, [
            'kind' => $document->kind,
        ]);

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }

    public function delete(Document $document): void
    {
        $isAttached = Application::query()
            ->where(function ($query) use ($document): void {
                $query->where('resume_document_id', $document->id)
                    ->orWhere('cover_letter_document_id', $document->id);
            })
            ->exists();
        if ($isAttached || $document->versions()->exists()) {
            throw ValidationException::withMessages([
                'document' => 'A document attached to an application or version history cannot be deleted.',
            ]);
        }

        if (! Storage::disk($document->disk)->delete($document->path)) {
            throw new \RuntimeException('The document file could not be deleted from storage.');
        }
        $this->activity->record('documents', 'Document deleted', $document, [
            'kind' => $document->kind,
        ]);
        $document->delete();
    }
}

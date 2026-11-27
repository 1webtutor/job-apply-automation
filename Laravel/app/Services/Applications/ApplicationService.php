<?php

namespace App\Services\Applications;

use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Document;
use App\Models\Job;
use App\Models\User;
use App\Repositories\ApplicationRepository;
use App\Services\Tenancy\TenantActivity;
use App\Services\Tenancy\UsageMeter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApplicationService
{
    public function __construct(
        private readonly ApplicationRepository $applications,
        private readonly UsageMeter $usage,
        private readonly TenantActivity $activity,
    ) {}

    public function create(array $data, User $actor): Application
    {
        return DB::transaction(function () use ($data, $actor): Application {
            $job = isset($data['job_id']) ? Job::query()->findOrFail($data['job_id']) : null;
            $resume = isset($data['resume_document_id'])
                ? Document::query()->where('kind', 'resume')->findOrFail($data['resume_document_id'])
                : null;
            $coverLetter = isset($data['cover_letter_document_id'])
                ? Document::query()->where('kind', 'cover_letter')->findOrFail($data['cover_letter_document_id'])
                : null;

            $application = Application::query()->create([
                ...$data,
                'job_id' => $job?->id,
                'resume_document_id' => $resume?->id,
                'cover_letter_document_id' => $coverLetter?->id,
                'user_id' => $actor->id,
                'status' => $data['status'] ?? 'saved',
                'applied_at' => $data['applied_at'] ?? (($data['status'] ?? 'saved') === 'applied' ? now() : null),
                'title' => $data['title'] ?? $job?->title,
                'company' => $data['company'] ?? $job?->company,
                'job_url' => $data['job_url'] ?? $job?->url,
                'platform' => $data['platform'] ?? $job?->platform,
                'location' => $data['location'] ?? $job?->location,
                'package' => $data['package'] ?? $job?->package,
            ]);

            ApplicationStatusHistory::query()->create([
                'application_id' => $application->id,
                'changed_by' => $actor->id,
                'from_status' => null,
                'to_status' => $application->status,
                'note' => 'Application added to pipeline.',
                'created_at' => now(),
            ]);

            $this->usage->consume('applications');
            $this->activity->record('applications', 'Application created', $application, [
                'status' => $application->status,
            ]);

            return $this->applications->find($application->id);
        });
    }

    public function update(Application $application, array $data, User $actor): Application
    {
        return DB::transaction(function () use ($application, $data, $actor): Application {
            $previousStatus = $application->status;
            $statusNote = $data['status_note'] ?? null;
            unset($data['status_note']);

            foreach (['resume_document_id' => 'resume', 'cover_letter_document_id' => 'cover_letter'] as $field => $kind) {
                if (array_key_exists($field, $data) && $data[$field] !== null) {
                    $data[$field] = Document::query()
                        ->where('kind', $kind)
                        ->findOrFail($data[$field])
                        ->id;
                }
            }

            if (($data['status'] ?? null) === 'applied' && ! isset($data['applied_at']) && ! $application->applied_at) {
                $data['applied_at'] = now();
            }
            $application->fill($data)->save();

            if ($application->status !== $previousStatus) {
                ApplicationStatusHistory::query()->create([
                    'application_id' => $application->id,
                    'changed_by' => $actor->id,
                    'from_status' => $previousStatus,
                    'to_status' => $application->status,
                    'note' => $statusNote,
                    'created_at' => now(),
                ]);
                $this->activity->record('applications', 'Application status changed', $application, [
                    'from' => $previousStatus,
                    'to' => $application->status,
                    'note' => $statusNote,
                ]);
            }

            return $this->applications->find($application->id);
        });
    }

    public function transition(Application $application, string $nextStatus, User $actor): Application
    {
        if (! in_array($nextStatus, Application::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Unknown application status.']);
        }

        return $this->update($application, ['status' => $nextStatus], $actor);
    }
}

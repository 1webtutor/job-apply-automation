<?php

namespace App\Services\Answers;

use App\Models\AnswerLibraryEntry;
use App\Services\Tenancy\TenantActivity;
use App\Services\Tenancy\UsageMeter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

final class AnswerLibraryService
{
    public function __construct(
        private readonly UsageMeter $usage,
        private readonly TenantActivity $activity,
    ) {}

    public function search(string $query, ?string $category, int $perPage = 25): LengthAwarePaginator
    {
        return AnswerLibraryEntry::query()
            ->where('approval_status', 'approved')
            ->when($category, fn ($builder) => $builder->where('category', $category))
            ->when($query !== '', function ($builder) use ($query): void {
                $tokens = array_filter(explode(' ', Str::lower($query)));
                $builder->where(function ($nested) use ($tokens): void {
                    foreach ($tokens as $token) {
                        $nested->orWhere('question', 'like', '%'.$token.'%')
                            ->orWhere('normalized_question', 'like', '%'.$token.'%');
                    }
                });
            })
            ->orderByDesc('updated_at')
            ->paginate(min(max($perPage, 1), 100));
    }

    public function suggest(string $question): ?AnswerLibraryEntry
    {
        $tokens = array_values(array_unique(array_filter(explode(' ', $this->normalize($question)))));
        if ($tokens === []) {
            return null;
        }

        $candidates = AnswerLibraryEntry::query()
            ->where('approval_status', 'approved')
            ->where(function ($query) use ($tokens): void {
                foreach (array_slice($tokens, 0, 12) as $token) {
                    $query->orWhere('normalized_question', 'like', '%'.$token.'%');
                }
            })
            ->limit(100)
            ->get();

        $ranked = $candidates->map(function (AnswerLibraryEntry $entry) use ($tokens): array {
            $candidateTokens = array_unique(explode(' ', $entry->normalized_question));
            $intersection = count(array_intersect($tokens, $candidateTokens));
            $union = count(array_unique([...$tokens, ...$candidateTokens]));

            return ['entry' => $entry, 'score' => $union > 0 ? $intersection / $union : 0.0];
        })->sortByDesc('score')->first();

        if (! $ranked || $ranked['score'] < 0.35) {
            return null;
        }

        $entry = $ranked['entry'];
        $entry->forceFill([
            'usage_count' => $entry->usage_count + 1,
            'last_used_at' => now(),
        ])->save();
        $this->usage->consume('ai_requests', context: ['operation' => 'answer_suggestion']);

        $this->activity->record(
            'answer-library',
            'Confirmed answer suggested for review',
            $entry,
            ['similarity' => round($ranked['score'], 4)],
        );

        return $entry->setAttribute('suggestion_similarity', round($ranked['score'], 4));
    }

    public function normalize(string $question): string
    {
        return trim(preg_replace('/[^a-z0-9]+/i', ' ', Str::lower($question)) ?? '');
    }
}

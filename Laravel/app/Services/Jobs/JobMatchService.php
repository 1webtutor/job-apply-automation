<?php

namespace App\Services\Jobs;

use App\Models\CandidateProfile;
use App\Models\Job;

final class JobMatchService
{
    public function score(Job $job, CandidateProfile $profile): array
    {
        $description = mb_strtolower($job->title.' '.$job->description);
        $skills = array_values(array_unique(array_map(
            static fn ($value) => mb_strtolower(trim((string) $value)),
            [
                ...($profile->technical_skills ?? []),
                ...($profile->frameworks ?? []),
                ...($profile->databases ?? []),
                ...($profile->cloud_technologies ?? []),
                ...($profile->devops_skills ?? []),
            ],
        )));
        $matched = array_values(array_filter($skills, static fn ($skill) => $skill !== '' && preg_match('/(?<![\pL\pN])'.preg_quote($skill, '/').'(?![\pL\pN])/iu', $description) === 1
        ));

        $signals = [];
        if ($skills !== []) {
            $signals['skills'] = count($matched) / count($skills);
        }
        if ($job->location && $profile->city) {
            $signals['location'] = str_contains(mb_strtolower($job->location), mb_strtolower($profile->city)) ? 1.0 : 0.0;
        }

        $weights = ['skills' => 0.7, 'location' => 0.3];
        $weightTotal = array_sum(array_intersect_key($weights, $signals));
        $score = $weightTotal > 0
            ? array_sum(array_map(fn ($key, $value) => $value * $weights[$key], array_keys($signals), $signals)) / $weightTotal
            : null;

        $level = match (true) {
            $score === null => 'insufficient_data',
            $score >= 0.8 => 'excellent',
            $score >= 0.6 => 'good',
            $score >= 0.4 => 'average',
            default => 'poor',
        };

        return [
            'score' => $score === null ? null : round($score * 100, 1),
            'level' => $level,
            'matched_skills' => $matched,
            'unmatched_skills' => array_values(array_diff($skills, $matched)),
            'signals' => $signals,
            'automatic_application' => false,
            'explanation' => 'Deterministic skills and location comparison; salary and experience are not inferred.',
        ];
    }
}

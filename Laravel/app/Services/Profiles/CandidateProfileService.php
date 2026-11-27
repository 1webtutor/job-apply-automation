<?php

namespace App\Services\Profiles;

use App\Models\CandidateProfile;
use App\Models\User;
use App\Services\Tenancy\TenantActivity;
use App\Services\Tenancy\UsageMeter;
use Illuminate\Support\Facades\DB;

final class CandidateProfileService
{
    public function __construct(
        private readonly UsageMeter $usage,
        private readonly TenantActivity $activity,
    ) {}

    public function save(User $user, array $data): CandidateProfile
    {
        return DB::transaction(function () use ($user, $data): CandidateProfile {
            $profile = CandidateProfile::query()->firstOrNew(['user_id' => $user->id]);
            $profile->fill($data);
            $profile->user_id = $user->id;
            $profile->save();
            $this->usage->consume('profile_updates', context: ['profile_id' => $profile->id]);

            $this->activity->record('candidate-profile', 'Candidate profile updated', $profile);

            return $profile->refresh();
        });
    }
}

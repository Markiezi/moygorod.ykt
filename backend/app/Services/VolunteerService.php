<?php

namespace App\Services;

use App\DTO\Volunteers\VolunteerSignupDto;
use App\Models\User;
use App\Models\VolunteerSignup;

class VolunteerService
{
    public function register(VolunteerSignupDto $data): void
    {
        VolunteerSignup::create([
            'name' => $data->name,
            'email' => $data->email,
            'message' => $data->message,
            'district_id' => $data->districtId,
            'status' => 'pending',
        ]);
    }

    public function respondForOpportunity(User $user, string $activity): VolunteerSignup
    {
        return VolunteerSignup::query()->firstOrCreate(
            ['user_id' => $user->id, 'activity' => $activity],
            [
                'name' => $user->name,
                'email' => $user->email,
                'age' => $user->age,
                'message' => $activity,
                'district_id' => $user->district_id,
                'status' => 'pending',
                'data_consent_at' => now(),
            ],
        );
    }
}

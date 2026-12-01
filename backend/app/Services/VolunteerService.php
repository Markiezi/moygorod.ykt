<?php

namespace App\Services;

use App\DTO\Volunteers\VolunteerSignupDto;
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
}

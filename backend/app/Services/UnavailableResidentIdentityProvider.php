<?php

namespace App\Services;

use App\Contracts\ResidentIdentityProvider;
use App\Models\District;
use App\Models\User;

class UnavailableResidentIdentityProvider implements ResidentIdentityProvider
{
    public function verify(User $user, District $district, string $reference): ?bool
    {
        return null;
    }
}

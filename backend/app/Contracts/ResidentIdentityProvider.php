<?php

namespace App\Contracts;

use App\Models\District;
use App\Models\User;

interface ResidentIdentityProvider
{
    public function verify(User $user, District $district, string $reference): ?bool;
}

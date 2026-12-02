<?php

namespace App\Services;

use App\Contracts\ResidentIdentityProvider;
use App\Models\District;
use App\Models\User;

class LocalResidentIdentityProvider implements ResidentIdentityProvider
{
    public function __construct(private readonly ?string $verificationCode) {}

    public function verify(User $user, District $district, string $reference): ?bool
    {
        if (! $this->verificationCode) {
            return null;
        }

        return hash_equals($this->verificationCode, $reference);
    }
}

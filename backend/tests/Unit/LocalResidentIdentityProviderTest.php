<?php

namespace Tests\Unit;

use App\Models\District;
use App\Models\User;
use App\Services\LocalResidentIdentityProvider;
use PHPUnit\Framework\TestCase;

class LocalResidentIdentityProviderTest extends TestCase
{
    public function test_it_only_accepts_the_configured_verification_code(): void
    {
        $provider = new LocalResidentIdentityProvider('local-demo-code');

        $this->assertTrue($provider->verify(new User(), new District(), 'local-demo-code'));
        $this->assertFalse($provider->verify(new User(), new District(), 'wrong-code'));
    }

    public function test_it_is_unavailable_without_a_configured_code(): void
    {
        $provider = new LocalResidentIdentityProvider(null);

        $this->assertNull($provider->verify(new User(), new District(), 'local-demo-code'));
    }
}

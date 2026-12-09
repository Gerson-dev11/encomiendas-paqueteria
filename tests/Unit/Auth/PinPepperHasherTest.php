<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Modules\Auth\Services\PinPepperHasher;
use Tests\TestCase;

final class PinPepperHasherTest extends TestCase
{
    public function test_hashes_and_verifies_secret_with_pepper(): void
    {
        config(['security.pepper' => 'super-secret-pepper-value']);

        $hasher = new PinPepperHasher;
        $hash = $hasher->hash('MyPin1234!');

        $this->assertNotSame('MyPin1234!', $hash);
        $this->assertTrue($hasher->verify('MyPin1234!', $hash));
        $this->assertFalse($hasher->verify('WrongPin!', $hash));
    }

    public function test_verification_fails_when_pepper_changes(): void
    {
        config(['security.pepper' => 'pepper-one']);

        $hasher = new PinPepperHasher;
        $hash = $hasher->hash('Secret1234!');

        config(['security.pepper' => 'pepper-two']);

        $this->assertFalse($hasher->verify('Secret1234!', $hash));
    }
}

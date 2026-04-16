<?php

declare(strict_types=1);

namespace Tests\Static;

use PHPUnit\Framework\TestCase;

final class PolicyRegistrationStaticTest extends TestCase
{
    private string $providerPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->providerPath = dirname(__DIR__, 2) . '/app/Providers/AuthServiceProvider.php';
    }

    public function test_auth_service_provider_registers_marketplace_policies(): void
    {
        $content = file_get_contents($this->providerPath);
        self::assertNotFalse($content);

        self::assertStringContainsString('\\App\\Models\\User::class => \\App\\Policies\\UserPolicy::class', $content);
        self::assertStringContainsString('\\App\\Models\\Listing::class => \\App\\Policies\\ListingPolicy::class', $content);
        self::assertStringContainsString('\\App\\Models\\Booking::class => \\App\\Policies\\BookingPolicy::class', $content);
    }

    public function test_auth_service_provider_registers_role_gates(): void
    {
        $content = file_get_contents($this->providerPath);
        self::assertNotFalse($content);

        self::assertStringContainsString("Gate::define('admin-access'", $content);
        self::assertStringContainsString("Gate::define('provider-access'", $content);
        self::assertStringContainsString("return \$user->role === 'admin';", $content);
    }
}

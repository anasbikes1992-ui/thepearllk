<?php

declare(strict_types=1);

namespace Tests\Static;

use PHPUnit\Framework\TestCase;

final class RouteGuardStaticTest extends TestCase
{
    private string $routePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->routePath = dirname(__DIR__, 2) . '/routes/api.php';
    }

    public function test_provider_and_admin_groups_are_role_guarded(): void
    {
        $content = file_get_contents($this->routePath);
        self::assertNotFalse($content);

        self::assertStringContainsString("Route::prefix('provider')->middleware('can:provider-access')->group(function ()", $content);
        self::assertStringContainsString("Route::prefix('admin')->middleware('can:admin-access')->group(function ()", $content);
    }

    public function test_expected_provider_endpoints_exist(): void
    {
        $content = file_get_contents($this->routePath);
        self::assertNotFalse($content);

        self::assertStringContainsString("Route::get('/dashboard'", $content);
        self::assertStringContainsString("Route::post('/bookings/{id}/accept'", $content);
        self::assertStringContainsString("Route::post('/earnings/request-payout'", $content);
    }

    public function test_expected_admin_endpoints_exist(): void
    {
        $content = file_get_contents($this->routePath);
        self::assertNotFalse($content);

        self::assertStringContainsString("Route::get('/users'", $content);
        self::assertStringContainsString("Route::post('/listings/{id}/approve'", $content);
        self::assertStringContainsString("Route::get('/analytics/overview'", $content);
    }
}

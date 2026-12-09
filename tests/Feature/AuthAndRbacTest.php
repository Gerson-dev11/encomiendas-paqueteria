<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Auth\Services\PinPepperHasher;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_register_assigns_default_repartidor_role_and_issues_signed_httponly_cookie(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Carlos Repartidor',
            'email' => 'carlos@encomiendas.test',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.role', 'repartidor');

        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');
        $cookie = $response->getCookie($cookieName, false);

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
    }

    public function test_login_and_access_protected_route_with_signed_cookie(): void
    {
        $driverRole = Role::query()->where('name', 'repartidor')->firstOrFail();
        $hasher = app(PinPepperHasher::class);

        User::query()->create([
            'role_id' => $driverRole->id,
            'name' => 'Ana Repartidora',
            'email' => 'ana@encomiendas.test',
            'password' => $hasher->hash('PinSeguro2026!'),
            'is_active' => true,
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'ana@encomiendas.test',
            'password' => 'PinSeguro2026!',
        ]);

        $loginResponse->assertOk();

        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');
        $cookie = $loginResponse->getCookie($cookieName, false);
        $this->assertNotNull($cookie);

        $meResponse = $this->withUnencryptedCookie($cookieName, (string) $cookie->getValue())
            ->getJson('/api/v1/auth/me');

        $meResponse->assertOk()
            ->assertJsonPath('data.email', 'ana@encomiendas.test')
            ->assertJsonPath('data.role', 'repartidor');
    }

    public function test_tampered_cookie_is_rejected_with_401(): void
    {
        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');

        $response = $this->withUnencryptedCookie($cookieName, 'tampered-payload.invalid-signature')
            ->getJson('/api/v1/auth/me');

        $response->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_AUTH_COOKIE');
    }

    public function test_admin_can_assign_extra_permissions_to_repartidor(): void
    {
        $driverRole = Role::query()->where('name', 'repartidor')->firstOrFail();
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $hasher = app(PinPepperHasher::class);

        $driver = User::query()->create([
            'role_id' => $driverRole->id,
            'name' => 'Repartidor Base',
            'email' => 'repartidor@encomiendas.test',
            'password' => $hasher->hash('Operador123!'),
            'is_active' => true,
        ]);

        $admin = User::query()->create([
            'role_id' => $adminRole->id,
            'name' => 'Admin Principal',
            'email' => 'admin@encomiendas.test',
            'password' => $hasher->hash('Admin1234!'),
            'is_active' => true,
        ]);

        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');

        $driverLogin = $this->postJson('/api/v1/auth/login', [
            'email' => $driver->email,
            'password' => 'Operador123!',
        ]);
        $driverCookie = (string) $driverLogin->getCookie($cookieName, false)?->getValue();

        $this->withUnencryptedCookie($cookieName, $driverCookie)
            ->putJson("/api/v1/admin/users/{$driver->id}/permissions", [
                'permissions' => ['customers.manage'],
            ])
            ->assertForbidden();

        $adminLogin = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'Admin1234!',
        ]);
        $adminCookie = (string) $adminLogin->getCookie($cookieName, false)?->getValue();

        $syncResponse = $this->withUnencryptedCookie($cookieName, $adminCookie)
            ->putJson("/api/v1/admin/users/{$driver->id}/permissions", [
                'permissions' => ['customers.manage', 'packages.create'],
            ]);

        $syncResponse->assertOk();
        $this->assertContains('customers.manage', $syncResponse->json('data.effective_permissions'));
        $this->assertContains('packages.create', $syncResponse->json('data.effective_permissions'));
    }
}

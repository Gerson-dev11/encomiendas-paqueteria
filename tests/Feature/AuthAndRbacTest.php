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

        $this->withCredentials();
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

    public function test_tampered_cookie_is_rejected_even_when_bearer_header_is_present(): void
    {
        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');

        $response = $this->withHeader('Authorization', 'Bearer some-fake-token')
            ->withUnencryptedCookie($cookieName, 'tampered-payload.invalid-signature')
            ->getJson('/api/v1/auth/me');

        $response->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_AUTH_COOKIE');
    }

    public function test_require_permission_middleware_is_fail_closed_when_no_attribute_is_declared(): void
    {
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $hasher = app(PinPepperHasher::class);

        $admin = User::query()->create([
            'role_id' => $adminRole->id,
            'name' => 'Admin Test',
            'email' => 'admin.failclosed@encomiendas.test',
            'password' => $hasher->hash('Admin1234!'),
            'is_active' => true,
        ]);

        \Illuminate\Support\Facades\Route::middleware(['auth.cookie', 'auth:sanctum', 'permission'])
            ->get('/api/v1/_test-unannotated', static fn () => response()->json(['ok' => true]));

        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'Admin1234!',
        ]);
        $cookie = (string) $login->getCookie($cookieName, false)?->getValue();

        $this->withUnencryptedCookie($cookieName, $cookie)
            ->getJson('/api/v1/_test-unannotated')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_admin_can_list_users_with_role_and_search_filters(): void
    {
        $driverRole = Role::query()->where('name', 'repartidor')->firstOrFail();
        $adminRole = Role::query()->where('name', 'admin')->firstOrFail();
        $hasher = app(PinPepperHasher::class);

        $admin = User::query()->create([
            'role_id' => $adminRole->id,
            'name' => 'Admin Listado',
            'email' => 'admin.list@encomiendas.test',
            'password' => $hasher->hash('Admin1234!'),
            'is_active' => true,
        ]);

        $driver = User::query()->create([
            'role_id' => $driverRole->id,
            'name' => 'Roberto Encomendista',
            'email' => 'roberto@encomiendas.test',
            'password' => $hasher->hash('Driver123!'),
            'is_active' => true,
        ]);

        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');

        $driverCookie = (string) $this->postJson('/api/v1/auth/login', [
            'email' => $driver->email,
            'password' => 'Driver123!',
        ])->getCookie($cookieName, false)?->getValue();

        $this->withUnencryptedCookie($cookieName, $driverCookie)
            ->getJson('/api/v1/admin/users')
            ->assertForbidden();

        auth()->forgetGuards();

        $adminCookie = (string) $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'Admin1234!',
        ])->getCookie($cookieName, false)?->getValue();

        $response = $this->withUnencryptedCookie($cookieName, $adminCookie)
            ->getJson('/api/v1/admin/users?role=repartidor&search=Roberto');

        $response->assertOk();
        $items = $response->json('data.data');
        $this->assertCount(1, $items);
        $this->assertSame('roberto@encomiendas.test', $items[0]['email']);
        $this->assertSame('repartidor', $items[0]['role']);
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

        auth()->forgetGuards();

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

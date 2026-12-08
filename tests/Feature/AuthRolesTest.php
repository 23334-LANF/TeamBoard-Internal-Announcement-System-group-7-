<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        // A throwaway admin-only route to test the middleware.
        Route::middleware(['web', 'auth', 'admin'])->get('/_test/admin-only', fn () => 'ok');
    }

    public function test_home_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_module_pages_require_login(): void
    {
        foreach (['/employees', '/announcements', '/documents'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_new_users_are_employees_by_default(): void
    {
        $user = User::factory()->create();

        $this->assertSame('employee', $user->fresh()->role);
        $this->assertFalse($user->isAdmin());
    }

    public function test_registration_cannot_make_an_admin(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $this->assertSame('employee', User::where('email', 'sneaky@example.com')->first()->role);
    }

    public function test_dashboard_shows_the_user_name(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe']);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Welcome, Jane Doe');
    }

    public function test_admin_middleware_blocks_employees(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/_test/admin-only')
            ->assertForbidden();
    }

    public function test_admin_middleware_allows_admins(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/_test/admin-only')
            ->assertOk();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout');

        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');
    }
}

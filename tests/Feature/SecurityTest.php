<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Security hardening checks (Member 5). See docs/security-report.md.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_headers_are_also_sent_on_error_pages(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_hsts_only_over_https(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_failed_login_is_logged_without_the_password(): void
    {
        Log::spy();
        User::factory()->create(['email' => 'jane@example.com']);

        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'wrong-secret']);

        Log::shouldHaveReceived('warning')->withArgs(
            fn ($message, $context) => $message === 'Failed login'
                && $context['email'] === 'jane@example.com'
                && ! str_contains(json_encode($context), 'wrong-secret')
        )->once();
    }

    public function test_successful_login_is_logged(): void
    {
        Log::spy();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        Log::shouldHaveReceived('info')->withArgs(fn ($message) => $message === 'User logged in')->once();
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_passwords_are_hashed(): void
    {
        $user = User::factory()->create(['password' => 'plain-text-secret']);

        $this->assertNotSame('plain-text-secret', $user->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $user->getRawOriginal('password'));
    }

    public function test_custom_404_page_is_shown(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found');
    }

    public function test_custom_403_page_is_shown(): void
    {
        $other = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/employees/{$other->id}/edit")
            ->assertForbidden()
            ->assertSee('Access denied');
    }

    public function test_session_cookie_is_http_only(): void
    {
        $cookie = collect($this->get('/login')->headers->getCookies())
            ->first(fn ($c) => $c->getName() === config('session.cookie'));

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }
}

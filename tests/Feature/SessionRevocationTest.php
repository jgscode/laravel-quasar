<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Goes through the real login, session rows and cookies, because actingAs() would hide a device
 * that signs itself back in through its "remember me" cookie.
 */
class SessionRevocationTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, array<string, string>> Cookies held by each simulated device. */
    private array $devices = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    public function test_password_reset_ends_every_session_of_that_user_only(): void
    {
        $user = User::factory()->create();
        $this->signIn('laptop', $user);
        $this->signIn('phone', $user, remember: true);
        $this->signIn('stranger', User::factory()->create());

        $this->requestFrom('guest', 'POST', '/api/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertNoContent();

        $this->assertSignedOut('laptop');
        $this->assertSignedOut('phone');
        $this->assertSignedIn('stranger');
    }

    public function test_rejected_password_reset_keeps_sessions(): void
    {
        $user = User::factory()->create();
        $this->signIn('laptop', $user);

        $this->requestFrom('guest', 'POST', '/api/reset-password', [
            'token' => 'invalido',
            'email' => $user->email,
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertUnprocessable();

        $this->assertSignedIn('laptop');
    }

    public function test_revoked_remembered_device_does_not_sign_itself_back_in(): void
    {
        $user = User::factory()->create();
        $this->signIn('phone', $user, remember: true);
        $phoneSession = $this->devices['phone'][config('session.cookie')];
        $this->signIn('laptop', $user, remember: true);

        $this->requestFrom('laptop', 'DELETE', "/api/account/sessions/{$phoneSession}")->assertNoContent();

        $this->assertSignedOut('phone');
        $this->assertSignedIn('laptop');
        $this->assertStillRemembered('laptop');
    }

    public function test_revoking_all_others_also_covers_remembered_devices(): void
    {
        $user = User::factory()->create();
        $this->signIn('phone', $user, remember: true);
        $this->signIn('tablet', $user);
        $this->signIn('laptop', $user, remember: true);

        $this->requestFrom('laptop', 'DELETE', '/api/account/sessions')->assertNoContent();

        $this->assertSignedOut('phone');
        $this->assertSignedOut('tablet');
        $this->assertSignedIn('laptop');
        $this->assertStillRemembered('laptop');
    }

    public function test_revoking_does_not_start_remembering_a_device_that_did_not_ask(): void
    {
        $this->signIn('laptop', User::factory()->create());

        $this->requestFrom('laptop', 'DELETE', '/api/account/sessions')->assertNoContent();

        $this->assertSignedIn('laptop');
        $this->assertArrayNotHasKey(Auth::guard('web')->getRecallerName(), $this->devices['laptop']);
    }

    public function test_password_change_ends_other_sessions_if_asked(): void
    {
        $user = User::factory()->create();
        $this->signIn('phone', $user, remember: true);
        $this->signIn('tablet', $user);
        $this->signIn('laptop', $user, remember: true);

        $this->changePassword('laptop', ['logout_other_sessions' => true])->assertNoContent();

        $this->assertSignedOut('phone');
        $this->assertSignedOut('tablet');
        $this->assertSignedIn('laptop');
        $this->assertStillRemembered('laptop');
    }

    public function test_password_change_keeps_other_sessions_if_not_asked(): void
    {
        $user = User::factory()->create();
        $this->signIn('tablet', $user);
        $this->signIn('laptop', $user, remember: true);

        $this->changePassword('laptop', ['logout_other_sessions' => false])->assertNoContent();

        $this->assertSignedIn('tablet');
        $this->assertStillRemembered('laptop');
    }

    public function test_password_change_must_say_what_happens_to_other_sessions(): void
    {
        $user = User::factory()->create();
        $this->signIn('laptop', $user);

        $this->changePassword('laptop')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('logout_other_sessions');

        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_admin_setting_a_users_password_ends_that_users_sessions(): void
    {
        $user = User::factory()->create();
        $this->signIn('laptop', $user);
        $this->signIn('phone', $user, remember: true);
        $this->signIn('admin', User::factory()->create(['is_admin' => true]));

        $this->updateUser('admin', $user, ['password' => 'nova-senha-123'])->assertOk();

        $this->assertSignedOut('laptop');
        $this->assertSignedOut('phone');
        $this->assertSignedIn('admin');
    }

    public function test_admin_editing_a_user_without_a_new_password_keeps_sessions(): void
    {
        $user = User::factory()->create();
        $this->signIn('phone', $user, remember: true);
        $this->signIn('admin', User::factory()->create(['is_admin' => true]));

        $this->updateUser('admin', $user, ['password' => ''])->assertOk();

        $this->assertSignedIn('phone');
        $this->assertStillRemembered('phone');
    }

    public function test_admin_setting_own_password_on_the_users_screen_stays_signed_in(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->signIn('phone', $admin, remember: true);
        $this->signIn('laptop', $admin, remember: true);

        $this->updateUser('laptop', $admin, ['password' => 'nova-senha-123'])->assertOk();

        $this->assertSignedOut('phone');
        $this->assertSignedIn('laptop');
        $this->assertStillRemembered('laptop');
    }

    /** @param  array<string, string>  $extra */
    private function updateUser(string $device, User $user, array $extra): TestResponse
    {
        return $this->requestFrom($device, 'PUT', "/api/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            ...$extra,
        ]);
    }

    private function signIn(string $device, User $user, bool $remember = false): void
    {
        $this->requestFrom($device, 'POST', '/api/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => $remember,
        ])->assertOk();
    }

    /** @param  array<string, bool>  $extra */
    private function changePassword(string $device, array $extra = []): TestResponse
    {
        return $this->requestFrom($device, 'PUT', '/api/account/password', [
            'current_password' => 'password',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
            ...$extra,
        ]);
    }

    private function assertSignedIn(string $device): void
    {
        $this->requestFrom($device, 'GET', '/api/user')->assertOk();
    }

    private function assertSignedOut(string $device): void
    {
        $this->requestFrom($device, 'GET', '/api/user')->assertUnauthorized();
    }

    /** Without the session cookie, only a valid "remember me" cookie can sign the device in. */
    private function assertStillRemembered(string $device): void
    {
        unset($this->devices[$device][config('session.cookie')]);

        $this->assertSignedIn($device);
    }

    /**
     * Sends a request with the device's cookies and keeps the ones it gets back, as a browser does.
     *
     * @param  array<string, mixed>  $data
     */
    private function requestFrom(string $device, string $method, string $uri, array $data = []): TestResponse
    {
        // Each request starts clean, as in production: nothing carried over from the previous device.
        Auth::forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app['cookie']->flushQueuedCookies();

        $this->defaultCookies = $this->devices[$device] ?? [];
        $response = $this->withCredentials()->json($method, $uri, $data);

        foreach ($response->headers->getCookies() as $cookie) {
            $this->devices[$device][$cookie->getName()] = $response->getCookie($cookie->getName())->getValue();
        }

        return $response;
    }
}

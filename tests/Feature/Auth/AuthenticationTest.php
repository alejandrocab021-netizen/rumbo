<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_with_two_factor_enabled_are_redirected_to_two_factor_challenge()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->withTwoFactor()->create();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_users_are_rate_limited()
    {
        $user = User::factory()->create();

        RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }

    public function test_login_screen_shows_rumbo_brand_on_the_base_domain()
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/login')
                ->where('organization', null),
            );
    }

    public function test_login_screen_shows_the_center_brand_on_its_subdomain()
    {
        config(['rumbo.base_domain' => 'rumbo.test']);

        $organization = Organization::factory()->create([
            'slug' => 'esperanza',
            'name' => 'Centro Esperanza',
            'short_name' => 'Esperanza',
        ]);

        $this->get('http://esperanza.rumbo.test/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/login')
                ->where('organization.id', $organization->id)
                ->where('organization.short_name', 'Esperanza'),
            );
    }

    public function test_failed_login_message_is_in_spanish()
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);
    }

    public function test_login_validation_errors_are_in_spanish()
    {
        $this->from(route('login'))
            ->post(route('login.store'), ['email' => '', 'password' => ''])
            ->assertSessionHasErrors([
                'email' => 'El campo correo es obligatorio.',
                'password' => 'El campo contraseña es obligatorio.',
            ]);
    }

    public function test_registration_is_disabled()
    {
        $this->assertFalse(Route::has('register'));
    }

    public function test_login_starts_the_session_clock()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->assertSame(now()->getTimestamp(), session('auth.started_at'));
    }

    public function test_session_closes_after_24_hours_even_with_activity()
    {
        $this->actingAsMember(Role::Admin);

        $this->get('/dashboard')->assertOk();

        $this->travel(23)->hours();
        $this->get('/dashboard')->assertOk();

        $this->travel(1)->hours();
        $this->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');
        $this->assertGuest();
    }

    public function test_session_cookie_expires_when_the_browser_closes()
    {
        $this->assertTrue(config('session.expire_on_close'));
        $this->assertSame(1440, config('session.lifetime'));
    }

    public function test_login_shows_demo_accounts_only_when_enabled()
    {
        config(['rumbo.demo_login' => false]);
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('demoAccounts', []));

        config(['rumbo.demo_login' => true]);
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->where('demoAccounts.0.email', 'admin@rumbo.test'));
    }

    public function test_demo_accounts_are_never_shown_in_production()
    {
        config(['rumbo.demo_login' => true]);
        $this->app['env'] = 'production';

        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('demoAccounts', []));
    }
}

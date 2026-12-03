<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\Organization;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
            'demoAccounts' => config('rumbo.demo_login') && ! app()->isProduction()
                ? config('rumbo.demo_accounts')
                : [],
            ...$this->brandingProps($request),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            ...$this->brandingProps($request),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
            ...$this->brandingProps($request),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
            ...$this->brandingProps($request),
        ]));

        Fortify::twoFactorChallengeView(fn (Request $request) => Inertia::render(
            'auth/two-factor-challenge',
            $this->brandingProps($request),
        ));

        Fortify::confirmPasswordView(fn (Request $request) => Inertia::render(
            'auth/confirm-password',
            $this->brandingProps($request),
        ));
    }

    /**
     * Las rutas de Fortify no pasan por el middleware 'tenant'. Para mostrar el nombre,
     * logo y color del centro en la pantalla de acceso, se resuelve el centro por subdominio
     * (<slug>.RUMBO_BASE_DOMAIN). Si ya hay un centro activo se respeta el compartido.
     *
     * @return array<string, mixed>
     */
    private function brandingProps(Request $request): array
    {
        if (current_organization() !== null) {
            return [];
        }

        $organization = self::organizationFromHost($request->getHost());

        return $organization ? ['organization' => $organization->toSharedArray()] : [];
    }

    /**
     * Centro activo que corresponde al subdominio, o null en el dominio base.
     */
    public static function organizationFromHost(string $host): ?Organization
    {
        $base = strtolower((string) config('rumbo.base_domain'));
        $host = strtolower($host);

        if ($base === '' || $host === $base || ! str_ends_with($host, '.'.$base)) {
            return null;
        }

        $slug = substr($host, 0, -strlen('.'.$base));

        if ($slug === '' || $slug === 'www' || str_contains($slug, '.')) {
            return null;
        }

        return Organization::where('slug', $slug)->where('active', true)->first();
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}

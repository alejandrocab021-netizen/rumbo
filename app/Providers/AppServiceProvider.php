<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Http\Middleware\EnforceSessionMaxAge;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentOrganization::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();

        // Detrás de un proxy que no avisa del HTTPS, APP_URL con https:// obliga a generar enlaces seguros.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Marca el inicio de la sesión para cerrarla a las 24 horas (EnforceSessionMaxAge).
        Event::listen(Login::class, fn () => session()->put(EnforceSessionMaxAge::SESSION_KEY, now()->getTimestamp()));
    }

    /**
     * Cada permiso del enum Permission es un Gate: $user->can('finance.manage').
     * El superadmin (alxforge) puede todo.
     */
    protected function configureAuthorization(): void
    {
        Gate::before(fn (User $user) => $user->is_superadmin ? true : null);

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        CarbonImmutable::setLocale('es');

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

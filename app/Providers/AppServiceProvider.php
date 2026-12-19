<?php

namespace App\Providers;

use App\Listeners\LogFailedAuthentication;
use App\Listeners\StoreAuthSessionVersion;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $applicationUrl = (string) config('app.url');
        $applicationScheme = parse_url($applicationUrl, PHP_URL_SCHEME);

        if (! is_string($applicationScheme) || ! in_array($applicationScheme, ['http', 'https'], true)) {
            throw new LogicException('APP_URL must use HTTP or HTTPS.');
        }

        URL::forceRootUrl($applicationUrl);
        URL::forceScheme($applicationScheme);

        $this->configureDefaults();
        Event::listen(Login::class, StoreAuthSessionVersion::class);
        Event::listen(Failed::class, LogFailedAuthentication::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);
        Model::preventLazyLoading(! app()->isProduction());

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

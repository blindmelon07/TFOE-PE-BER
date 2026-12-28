<?php

namespace App\Providers;

use App\Listeners\AuthEventSubscriber;
use App\Models\Remittance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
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
        $this->configureDefaults();

        Event::subscribe(AuthEventSubscriber::class);

        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            // Remittance actions record which officer handed over or received money, so admins
            // go through the policy like everyone else (they may view, but not act as a party).
            $subject = $arguments[0] ?? null;

            if ($subject === Remittance::class || $subject instanceof Remittance) {
                return null;
            }

            return $user->hasRole(User::ROLE_ADMIN) ? true : null;
        });

        $this->configureRateLimiting();

        $this->configureErrorPages();
    }

    /**
     * Named limiters keep a separate counter per action, so heavy use of one feature
     * (e.g. report exports) never blocks another (e.g. changing a password).
     */
    protected function configureRateLimiting(): void
    {
        $actor = fn (Request $request): string => (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());

        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(20)->by('login:'.$request->ip()));
        RateLimiter::for('password-reset', fn (Request $request): Limit => Limit::perMinute(6)->by('password-reset:'.$request->ip()));
        // A whole club may register over one shared connection at a meeting, so this limit is generous.
        RateLimiter::for('registration', fn (Request $request): array => [
            Limit::perMinute(15)->by('registration-minute:'.$request->ip()),
            Limit::perHour(120)->by('registration-hour:'.$request->ip()),
        ]);
        RateLimiter::for('sensitive', fn (Request $request): Limit => Limit::perMinute(6)->by('sensitive:'.$actor($request)));
        RateLimiter::for('exports', fn (Request $request): Limit => Limit::perMinute(30)->by('exports:'.$actor($request)));
        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(10)->by('checkout:'.$actor($request)));
        RateLimiter::for('webhooks', fn (Request $request): Limit => Limit::perMinute(120)->by('webhooks:'.$request->ip()));
    }

    /**
     * Page visits that fail render a branded error page instead of Laravel's plain one.
     *
     * A form submitted after the session expired (419) goes back to the form with a toast, which also gives the page
     * a fresh CSRF token so the retry works. Other failed form submissions fall through to the default response so
     * the Toaster can show an alert without navigating away. Server errors keep the debug page while debugging.
     */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ExceptionResponse|RedirectResponse|null {
            $status = $response->statusCode();

            if ($status === 419 && ! $response->request->isMethod('GET')) {
                Inertia::flash('toast', ['type' => 'error', 'message' => 'Your session expired. Please try again.']);

                return back();
            }

            $handledStatuses = [400, 401, 403, 404, 405, 419, 429];

            if (! config('app.debug')) {
                array_push($handledStatuses, 500, 503);
            }

            if (! $response->request->isMethod('GET') || ! in_array($status, $handledStatuses, true)) {
                return null;
            }

            return $response->render('error-page', [
                'status' => $status,
                'home_url' => $response->request->user()?->homeRoute() ?? route('login'),
            ])->withSharedData();
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : Password::min(8),
        );
    }
}

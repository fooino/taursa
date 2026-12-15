<?php

namespace App\Providers;

use App\Events\TradeClosed;
use App\Listeners\RecalculateAccountBalanceListener;
use App\Support\Accounts\SelectedAccount;
use App\Support\Numbers;
use App\Support\Timezone\TimezoneContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(
            abstract: TimezoneContext::class,
            concrete: static fn(): TimezoneContext => new TimezoneContext,
        );

        $this->app->scoped(
            abstract: SelectedAccount::class,
            concrete: static fn(): SelectedAccount => new SelectedAccount,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (date_default_timezone_get() !== 'UTC') {
            throw new RuntimeException(message: sprintf('The PHP default timezone must be UTC, [%s] given.', date_default_timezone_get()));
        }

        Blueprint::macro(name: 'amount', macro: fn(string $column) => $this->decimal(column: $column, total: 40, places: Numbers::AMOUNT_DECIMALS));
        Blueprint::macro(name: 'percent', macro: fn(string $column) => $this->decimal(column: $column, total: 10, places: Numbers::PERCENT_DECIMALS));

        $this->configureDefaults();
        $this->configureRateLimiting();

        Event::listen(TradeClosed::class, RecalculateAccountBalanceListener::class);
    }

    /**
     * Configure default behaviors for a predictable local application.
     */
    protected function configureDefaults(): void
    {
        Model::shouldBeStrict(!app()->isProduction());

        Password::defaults(
            fn(): Password|null => app()->isProduction()
                ? Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : null,
        );
    }

    /**
     * Throttle login attempts by email and IP.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for(name: 'login', callback: static function (Request $request): Limit {
            $throttleKey = Str::transliterate(
                Str::lower((string) $request->input(key: 'email')) . '|' . $request->ip(),
            );

            return Limit::perMinute(maxAttempts: 5)->by(key: $throttleKey);
        });
    }
}

<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();
        Gate::before(fn ($user, $ability) => $user->hasPermission($ability) ? true : null);
        Blade::directive('n', fn ($e) => "<?php echo n($e); ?>");
        Blade::directive('money', fn ($e) => "<?php echo money($e); ?>");
        Blade::directive('date', fn ($e) => "<?php echo fdate($e); ?>");
    }
}

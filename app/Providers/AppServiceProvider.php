<?php

namespace App\Providers;

use App\View\Composers\NavigationComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Expense\Policies\ExpensePolicy;
use Modules\Settlement\Models\Settlement;
use Modules\Settlement\Policies\SettlementPolicy;
use Modules\Trip\Models\Trip;
use Modules\Trip\Policies\TripPolicy;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // A debug page shows source code and configuration. Whatever .env says,
        // production never renders one.
        if ($this->app->isProduction()) {
            config(['app.debug' => false]);
        }

        // Surface N+1 queries while developing and testing
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::policy(Trip::class, TripPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(Settlement::class, SettlementPolicy::class);

        Paginator::defaultView('components.ui.pagination');
        View::composer('layouts.app', NavigationComposer::class);

        Blade::directive('money', fn (string $expression) => '<?php echo e('.Money::class."::format({$expression})); ?>");
    }
}

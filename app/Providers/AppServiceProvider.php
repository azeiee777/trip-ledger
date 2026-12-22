<?php

namespace App\Providers;

use App\View\Composers\NavigationComposer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Modules\Core\Support\Money;
use Modules\Expense\Models\Expense;
use Modules\Expense\Policies\ExpensePolicy;
use Modules\Member\Models\Person;
use Modules\Member\Policies\PersonPolicy;
use Modules\Member\Services\PeopleDirectory;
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

        // New passwords only; existing ones keep working
        Password::defaults(fn () => Password::min(8)->letters()->numbers()->max(255));

        Gate::define('admin', fn ($user) => in_array($user->id, config('ledger.admins'), true));

        Gate::policy(Trip::class, TripPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);
        Gate::policy(Settlement::class, SettlementPolicy::class);
        Gate::policy(Person::class, PersonPolicy::class);

        // Only a confirmed address proves that earlier invites were meant for this account
        Event::listen(Verified::class, fn (Verified $event) => app(PeopleDirectory::class)->claimInvites($event->user));

        Paginator::defaultView('components.ui.pagination');
        View::composer('layouts.app', NavigationComposer::class);

        Blade::directive('money', fn (string $expression) => '<?php echo e('.Money::class."::format({$expression})); ?>");
    }
}

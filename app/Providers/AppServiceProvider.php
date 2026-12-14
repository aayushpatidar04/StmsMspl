<?php

namespace App\Providers;

use App\Models\Alert;
use App\Models\PendingAction;
use App\Models\ServiceTicket;
use App\Models\ServiceVisit;
use App\Models\TicketAssignment;
use App\Models\User;
use App\Observers\PendingActionObserver;
use App\Observers\ServiceTicketObserver;
use App\Observers\ServiceVisitObserver;
use App\Observers\TicketAssignmentObserver;
use App\Services\EngineerLinkService;
use App\Services\NotificationService;
use App\Services\WorkingHoursCalculator;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(NotificationService::class);
        $this->app->singleton(WorkingHoursCalculator::class);
        $this->app->singleton(EngineerLinkService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Role-based abilities, e.g. @can('tickets.assign') or ->middleware('can:tickets.assign')
        foreach (array_keys(config('stms.abilities')) as $ability) {
            Gate::define($ability, fn (User $user) => $user->hasAbility($ability));
        }

        RateLimiter::for('public-request', fn (Request $r) => [Limit::perMinute(3)->by($r->ip()), Limit::perHour(20)->by($r->ip())]);
        RateLimiter::for('engineer', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));

        // Register model observers for Google Sheets sync
        ServiceTicket::observe(ServiceTicketObserver::class);
        TicketAssignment::observe(TicketAssignmentObserver::class);
        ServiceVisit::observe(ServiceVisitObserver::class);
        PendingAction::observe(PendingActionObserver::class);

        $this->applyRuntimeSettings();

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('unreadAlerts', $user ? Alert::where('user_id', $user->id)->whereNull('read_at')->count() : 0);
        });
    }

    /** SMTP and branding settings configured in the Admin Panel override .env values. */
    protected function applyRuntimeSettings(): void
    {
        try {
            if ($host = Settings::get('smtp_host')) {
                $enc = Settings::get('smtp_encryption');
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $host,
                    'mail.mailers.smtp.port' => (int) (Settings::get('smtp_port') ?: 587),
                    'mail.mailers.smtp.username' => Settings::get('smtp_username'),
                    'mail.mailers.smtp.password' => Settings::get('smtp_password'),
                    'mail.mailers.smtp.scheme' => $enc === 'ssl' ? 'smtps' : 'smtp',
                    'mail.mailers.smtp.timeout' => 20,
                ]);
            }
            if ($from = Settings::get('mail_from_address')) {
                config(['mail.from.address' => $from, 'mail.from.name' => Settings::get('mail_from_name') ?: config('stms.short_name').' Service Support']);
            }
        } catch (\Throwable) {
            // Settings table may not exist yet during installation
        }
    }
}

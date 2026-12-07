<?php

namespace App\Providers;

use App\Models\User;
use App\Support\PublicBooking;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        if (config('app.env') === 'production' && str_starts_with(config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Blade::if('messengerBooking', [PublicBooking::class, 'usesMessenger']);
        Gate::define('request-booking', fn (User $user) => $user->role === User::GUEST);
        $isStaff = fn (User $user) => in_array($user->role, [User::OWNER, User::MANAGER], true);
        Gate::define('manage-bookings', $isStaff);
        Gate::define('manage-staff', fn (User $user) => $user->role === User::OWNER);
        Gate::define('manage-spaces', $isStaff);
    }
}

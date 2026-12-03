<?php

namespace App\Providers;

use App\Http\Middleware\EnsureActiveUser;
use App\Support\NativeRandomSource;
use App\Support\RandomSource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        $this->app->bind(RandomSource::class, NativeRandomSource::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        Gate::define('operate', fn ($user) => $user->is_active && in_array($user->role, ['admin', 'facilitator'], true));
        Gate::define('manage', fn ($user) => $user->is_active && $user->role === 'admin');
        Livewire::addPersistentMiddleware([EnsureActiveUser::class]);
    }
}

<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        $this->app->bind(\App\Support\RandomSource::class, \App\Support\NativeRandomSource::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        \Illuminate\Support\Facades\Gate::define('operate', fn ($user) => $user->is_active && in_array($user->role,['admin','facilitator'],true));
        \Illuminate\Support\Facades\Gate::define('manage', fn ($user) => $user->is_active && $user->role === 'admin');
        \Livewire\Livewire::addPersistentMiddleware([\App\Http\Middleware\EnsureActiveUser::class]);
    }
}

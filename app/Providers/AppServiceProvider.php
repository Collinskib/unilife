<?php

namespace App\Providers;

use App\Models\University;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('admin', fn ($user) => $user->role === 'admin');

        View::composer('layouts.app', fn ($view) => $view->with(
            'layoutUniversities', University::orderBy('name')->get(['id', 'name'])
        ));
    }
}

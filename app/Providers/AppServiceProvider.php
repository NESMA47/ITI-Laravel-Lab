<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use App\Models\Post;
use App\Policies\PostPolicy;
use Illuminate\Support\Facades\Gate;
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
        Vite::prefetch(concurrency: 3);
Paginator::useBootstrapFive(); 
Gate::policy(Post::class, PostPolicy::class);

Gate::before(function ($user, $ability) {
    if ($user->role==='super-admin') {
        return true; 
    }       

});
Gate::define('is-admin', function ($user) {
    return $user->role=== 'admin';
    });
    Gate::define('is-super-admin', function ($user) {
        return $user->role === 'super-admin';
    });
     
}
}

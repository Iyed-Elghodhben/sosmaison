<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // JWT guard (auth:api), not Laravel's default session-based 'web'
        // guard — every other route in this app is a stateless bearer-token
        // API too.
        Broadcast::routes(['middleware' => ['auth:api'], 'prefix' => 'api/v1']);

        require base_path('routes/channels.php');
    }
}

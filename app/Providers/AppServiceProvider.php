<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Minishlink\WebPush\WebPush;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Client Web Push signé avec les clés VAPID (config/webpush.php).
        $this->app->bind(WebPush::class, fn () => new WebPush([
            'VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ],
        ], ['TTL' => config('webpush.ttl'), 'urgency' => 'high'], new Client(['timeout' => 10, 'connect_timeout' => 5])));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Une porte (Gate) par permission : @can('pos.discount'), $user->can('stock.manage'), middleware can:…
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }
    }
}

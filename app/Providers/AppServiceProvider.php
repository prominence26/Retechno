<?php
namespace App\Providers;

use App\Models\Conversation;
use App\Models\DeviceListing;
use App\Models\Order;
use App\Policies\ConversationPolicy;
use App\Policies\DeviceListingPolicy;
use App\Policies\OrderPolicy;
use App\Services\DeploymentPreview;
use App\Services\Gateway\DisabledGateway;
use App\Services\Gateway\HttpGateway;
use App\Services\Gateway\PaymentGateway;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use PDO;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (DeploymentPreview::hosted()) {
            $databaseUrl = config('database.connections.pgsql.url') ?: env('DATABASE_URL');
            config(['database.connections.pgsql.url' => $databaseUrl]);

            $host = parse_url((string) $databaseUrl, PHP_URL_HOST);
            if (is_string($host) && str_contains($host, '-pooler.')) {
                // Bind parameters without named statements that PDO would deallocate inside transactions.
                config(['database.connections.pgsql.options.'.PDO::PGSQL_ATTR_DISABLE_PREPARES => true]);
            }
        }
        $this->app->bind(PaymentGateway::class, function () {
            if (config('retecho.payment_gateway') === 'http'
                && str_starts_with((string) config('retecho.payment_endpoint'), 'https://')
                && config('retecho.payment_token') && strlen((string) config('retecho.webhook_secret')) >= 32) {
                return new HttpGateway;
            }
            return new DisabledGateway;
        });
    }

    public function boot(): void
    {
        Gate::policy(DeviceListing::class, DeviceListingPolicy::class);
        Gate::policy(Conversation::class, ConversationPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
    }
}

<?php
namespace App\Http\Middleware;

use App\Services\PaymentService;
use App\Services\DeploymentPreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        if ((DeploymentPreview::hosted() || app()->environment('local')) && $request->is('/', 'buy', 'cart', 'orders/*')
            && Cache::add('preview:last_reservation_check', true, 60)) {
            app(PaymentService::class)->expireReservations();
        }
        return [
            ...parent::share($request),
            'auth' => ['user' => $user && ! $user->suspended_at
                ? $user->only('id', 'name', 'role', 'username', 'email', 'demo')
                : null],
            'basketCount' => fn () => $user ? ($user->cart?->listings()->count() ?? 0) : 0,
            'demoCatalog' => DeploymentPreview::catalog(),
            'simulation' => fn () => app(PaymentService::class)->simulatorEnabled(),
            'flash' => fn () => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error')],
        ];
    }
}

<?php
namespace App\Http\Controllers;

use App\Http\Resources\ListingResource;
use App\Models\DeviceCategory;
use App\Models\DeviceListing;
use App\Models\ListingImage;
use App\Models\ListingReport;
use App\Models\User;
use App\Services\Catalog;
use App\Services\ImpactService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CatalogController
{
    public function __construct(private Catalog $catalog) {}

    public function home(Request $request, ImpactService $impact)
    {
        $user = $request->user();
        $query = $this->catalog->listings($user);
        return Inertia::render('Home', [
            'categories' => $this->categories(),
            'featured' => ListingResource::collection((clone $query)->orderByDesc('featured')->latest('id')->limit(4)->get())->resolve(),
            'recent' => ListingResource::collection((clone $query)->latest()->limit(4)->get())->resolve(),
            'recommended' => $user ? ListingResource::collection((clone $query)->where('seller_id', '!=', $user->id)
                ->when($user->favorites()->exists(), fn ($q) => $q->whereIn('device_category_id', $user->favorites()->select('device_category_id')))
                ->orderByDesc('views')->limit(4)->get())->resolve() : [],
            ...$impact->dashboard($user?->id), 'balance' => $user?->wallet?->simulatedBalance() ?? 0,
        ]);
    }

    public function browse(Request $request)
    {
        $filters = $this->filters($request);
        $user = $request->user();
        if ($user && ($filters['q'] ?? '')) {
            DB::table('recent_searches')->upsert([['user_id' => $user->id, 'term' => $filters['q'],
                'updated_at' => now(), 'created_at' => now()]], ['user_id', 'term'], ['updated_at']);
        }
        $listings = $this->catalog->sort($this->catalog->filter($this->catalog->listings($user), $filters), $filters['sort'] ?? null)
            ->paginate(12)->withQueryString();
        return Inertia::render('Marketplace', ['products' => ListingResource::collection($listings),
            'categories' => $this->categories(), 'filters' => (object) $filters,
            'searches' => $user ? DB::table('recent_searches')->where('user_id', $user->id)->latest('updated_at')->limit(10)->pluck('term') : []]);
    }

    public function api(Request $request)
    {
        $filters = $this->filters($request);
        return ListingResource::collection($this->catalog->sort($this->catalog->filter($this->catalog->listings(), $filters), $filters['sort'] ?? null)
            ->paginate(12)->withQueryString());
    }

    public function suggestions(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|max:100']);
        return response()->json($this->catalog->filter($this->catalog->listings(), $data)
            ->orderByDesc('views')->limit(5)->get(['id', 'title'])->map->only(['id', 'title']));
    }

    public function show(Request $request, int $listing)
    {
        $product = $this->catalog->listings($request->user())->findOrFail($listing);
        $product->increment('views');
        return Inertia::render('Product', ['product' => ListingResource::make($product)->resolve(),
            'similar' => ListingResource::collection($this->catalog->listings($request->user())
                ->where('device_category_id', $product->device_category_id)->whereKeyNot($product->id)->latest()->limit(4)->get())->resolve()]);
    }

    public function image(Request $request, ListingImage $image)
    {
        $listing = $image->listing;
        abort_unless($listing, 404);
        $user = $request->user();
        abort_unless(DeviceListing::publiclyAvailable()->whereKey($listing->id)->exists()
            || ($user && ! $user->suspended_at && ($user->id === $listing->seller_id || $user->role === 'admin')), 404);
        return app(\App\Services\SafeImage::class)->response($image->path, 300);
    }

    public function saved(Request $request)
    {
        $products = $this->catalog->listings($request->user())->whereIn('device_listings.id', $request->user()->favorites()->select('device_listings.id'))->latest()->get();
        return Inertia::render('Buyer', ['section' => 'saved', 'products' => ListingResource::collection($products)->resolve()]);
    }

    public function compare(Request $request)
    {
        $query = $this->catalog->listings($request->user());
        $user = $request->user();
        $query = $user ? $query->whereIn('device_listings.id', $user->comparisons()->select('device_listings.id'))
            : $query->whereIn('device_listings.id', $request->session()->get('comparison', []));
        return Inertia::render('Buyer', ['section' => 'compare', 'products' => ListingResource::collection($query->get())->resolve()]);
    }

    public function toggle(Request $request, int $listing, string $kind)
    {
        abort_unless(in_array($kind, ['saved', 'compare'], true), 404);
        $user = $request->user();
        if ($kind === 'saved' && ! $user) return redirect('/login');
        $action = $request->validate(['remove' => 'sometimes|boolean']);
        $remove = $action['remove'] ?? false;
        if (! $remove) DeviceListing::publiclyAvailable()->findOrFail($listing);
        if ($user) {
            abort_if($user->suspended_at, 403);
            DB::transaction(function () use ($user, $kind, $listing, $remove) {
                User::lockForUpdate()->findOrFail($user->id);
                $relation = $kind === 'saved' ? $user->favorites() : $user->comparisons();
                if ($remove) {
                    $relation->detach($listing);
                } else {
                    if ($kind === 'compare' && ! $relation->whereKey($listing)->exists() && $relation->count() >= 4) {
                        throw ValidationException::withMessages(['comparison' => 'Remove a device before adding another.']);
                    }
                    $relation->syncWithoutDetaching([$listing]);
                }
            });
        } else {
            $ids = array_diff($request->session()->get('comparison', []), [$listing]);
            if (! $remove) {
                if (count($ids) >= 4) return back()->with('error', 'Remove a device before adding another.');
                $ids[] = $listing;
            }
            $request->session()->put('comparison', array_values($ids));
        }
        return back()->with('success', $kind === 'saved' ? ($remove ? 'Removed from saved products.' : 'Product saved.')
            : ($remove ? 'Removed from comparison.' : 'Device added to comparison.'));
    }

    public function clearSearch(Request $request)
    {
        DB::table('recent_searches')->where('user_id', $request->user()->id)->delete();
        return back();
    }

    public function seller(Request $request, string $username)
    {
        $seller = User::where('username', $username)->where('role', 'seller')->whereNull('suspended_at')->with('profile')->withAvg('reviews', 'rating')->firstOrFail();
        abort_if($seller->demo && ! \App\Services\DeploymentPreview::catalog(), 404);
        $reviews = $seller->reviews()->with('buyer:id,username')->latest()->limit(25)->get();
        return Inertia::render('Buyer', ['section' => 'seller', 'seller' => [
            'name' => $seller->name, 'username' => $seller->username, 'bio' => $seller->profile?->bio,
            'joined' => $seller->created_at->toDateString(), 'rating' => $seller->reviews_avg_rating, 'demo' => $seller->demo,
            'completed' => DB::table('order_items')->join('payments', 'payments.order_id', '=', 'order_items.order_id')
                ->where('seller_id', $seller->id)->where('order_items.status', 'completed')->where('payments.simulated', false)
                ->where('payments.status', 'succeeded')->count(), 'reviews' => $reviews->map(fn ($r) => [
                    'rating' => $r->rating, 'body' => $r->body, 'buyer' => $r->buyer->username, 'date' => $r->created_at->toDateString(),
                ]),
        ], 'products' => ListingResource::collection($this->catalog->listings($request->user())->where('seller_id', $seller->id)->latest()->limit(24)->get())->resolve()]);
    }

    public function report(Request $request, int $listing)
    {
        $product = DeviceListing::publiclyAvailable()->findOrFail($listing);
        abort_if($product->seller_id === $request->user()->id, 403);
        $data = $request->validate(['reason' => 'required|in:hardware,description,fraud,images,other', 'details' => 'required|string|max:2000']);
        $report = ListingReport::firstOrCreate(['device_listing_id' => $listing, 'reporter_id' => $request->user()->id], $data);
        return back()->with('success', $report->wasRecentlyCreated ? 'Report submitted for review.' : 'You already reported this listing.');
    }

    private function categories()
    {
        return DeviceCategory::where('enabled', true)->orderBy('id')->get(['id', 'slug', 'name']);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => 'nullable|string|max:100', 'category' => 'nullable|alpha_dash:ascii|max:60',
            'condition' => ['nullable', Rule::in(DeviceListing::CONDITIONS)], 'verification' => 'nullable|in:verified,demo',
            'min_price' => 'nullable|integer|min:0|max:10000000000', 'max_price' => 'nullable|integer|min:0|max:10000000000',
            'sort' => 'nullable|in:newest,popular,price_asc,price_desc',
        ]);
    }
}

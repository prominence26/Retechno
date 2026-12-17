<?php
namespace App\Http\Controllers;

use App\Http\Requests\ListingRequest;
use App\Http\Resources\ListingResource;
use App\Models\Conversation;
use App\Models\DeviceListing;
use App\Models\DeviceReferenceProfile;
use App\Models\OrderItem;
use App\Services\DeploymentPreview;
use App\Services\ImpactService;
use App\Services\ListingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SellerController
{
    public function info()
    {
        return Inertia::render('Seller', ['section' => 'info']);
    }

    public function enroll(Request $request)
    {
        $request->user()->forceFill(['role' => 'seller'])->save();
        \App\Models\AuditLog::record($request->user(), 'user.enrolled_as_seller', $request->user());
        return redirect('/sell')->with('success', 'Your seller account is ready.');
    }

    public function index(Request $request, ImpactService $impact)
    {
        $seller = $request->user();
        $listings = $seller->listings()->with('reference.device.brand', 'category', 'images', 'ledger', 'seller', 'recentConversation')
            ->withCount('conversations')->latest()->paginate(20);
        return Inertia::render('Seller', ['section' => 'inventory', 'products' => ListingResource::collection($listings),
            'stats' => [
                'Active listings' => $seller->listings()->where('status', 'active')->count(),
                'Reserved' => $seller->listings()->where('status', 'reserved')->count(),
                'Sold' => $seller->listings()->where('status', 'sold')->count(),
                'Open conversations' => Conversation::where('seller_id', $seller->id)->where('status', '!=', 'closed')->count(),
                'Completed items' => OrderItem::where('seller_id', $seller->id)->where('status', 'completed')->count(),
                'Seller rating' => $seller->reviews()->avg('rating') ? round($seller->reviews()->avg('rating'), 1) : '—',
            ], ...$impact->dashboard($seller->id)]);
    }

    public function create()
    {
        $models = DeviceReferenceProfile::where('active', true)
            ->when(! DeploymentPreview::catalog(), fn ($query) => $query->where('demo', false))
            ->with('device.brand', 'device.category')->orderBy('demo')->latest('id')->get()
            ->filter(fn ($profile) => $profile->device->category->enabled)->unique('device_model_id')->values()->map(fn ($profile) => [
                'manufacturer' => $profile->device->brand->name, 'identifier' => $profile->device->identifier, 'name' => $profile->device->name,
                'sample' => $profile->demo ? [
                    'ram' => $profile->configurations[0][0] ?? $profile->ram_options[0],
                    'storage' => $profile->configurations[0][1] ?? $profile->storage_options[0],
                    'architecture' => $profile->architecture,
                ] : null,
            ]);
        return Inertia::render('Seller', ['section' => 'new', 'models' => $models]);
    }

    public function store(ListingRequest $request, ListingService $listings)
    {
        $sample = $request->boolean('sample_hardware');
        abort_if($sample && ! DeploymentPreview::catalog(), 403);
        $listings->create($request->user(), $request->validated(), $request->file('images', []), $sample);
        return redirect('/sell')->with('success', 'Hardware checks passed. Your listing is live.');
    }

    public function edit(DeviceListing $listing)
    {
        Gate::authorize('update', $listing);
        return Inertia::render('Seller', ['section' => 'edit', 'product' => ListingResource::make($listing)->resolve(),
            'canDelete' => $listing->canBeDeleted()]);
    }

    public function update(Request $request, DeviceListing $listing, ListingService $service)
    {
        Gate::authorize('update', $listing);
        $data = $request->validate(['title' => 'required|string|max:150', 'description' => 'required|string|max:5000',
            'condition' => ['required', Rule::in(DeviceListing::CONDITIONS)], 'price' => 'required|integer|between:1000,10000000000',
            'images' => 'nullable|array|max:5', 'images.*' => 'required|image|mimes:jpeg,png,webp|max:6144|dimensions:max_width=4000,max_height=4000']);
        $service->revise($listing, $request->user(), collect($data)->except('images')->all(), $request->file('images', []));
        return back()->with('success', 'Listing updated.');
    }

    public function status(Request $request, DeviceListing $listing, ListingService $service)
    {
        Gate::authorize('update', $listing);
        $data = $request->validate(['status' => 'required|in:active,archived,cancelled,sold']);
        $service->sellerStatus($listing, $request->user(), $data['status']);
        return back()->with('success', 'Listing status updated.');
    }

    public function destroy(Request $request, DeviceListing $listing, ListingService $service)
    {
        Gate::authorize('delete', $listing);
        $service->delete($listing, $request->user());
        return redirect('/sell')->with('success', 'Listing deleted.');
    }
}

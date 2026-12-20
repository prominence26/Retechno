<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListingRequest;
use App\Models\DeviceCategory;
use App\Models\DeviceListing;
use App\Models\DeviceModel;
use App\Models\DeviceReferenceProfile;
use App\Models\ListingReport;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|integer',
            'condition' => 'nullable|in:'.implode(',', array_keys(DeviceListing::CONDITIONS)),
            'min_price' => 'nullable|integer|min:0',
            'max_price' => 'nullable|integer|min:0',
        ]);

        $query = DeviceListing::available()->with(['images', 'seller', 'deviceModel.referenceProfile']);

        if (isset($filters['q'])) {
            $keyword = '%'.$filters['q'].'%';
            $query->where(function ($search) use ($keyword) {
                $search->whereLike('title', $keyword)->orWhereLike('description', $keyword);
            });
        }
        if (isset($filters['category'])) {
            $query->whereHas('deviceModel', fn ($model) => $model->where('device_category_id', $filters['category']));
        }
        if (isset($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }
        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        return view('listings.index', [
            'listings' => $query->latest('id')->paginate(12)->withQueryString(),
            'categories' => DeviceCategory::orderBy('name')->get(),
            'conditions' => DeviceListing::CONDITIONS,
        ]);
    }

    public function show(DeviceListing $listing)
    {
        $user = Auth::user();
        $isOwner = $user && $user->id == $listing->seller_id;
        $isAdmin = $user && $user->role == 'admin';
        $isAvailable = $listing->status == 'active' && ! $listing->seller->suspended_at;
        abort_unless($isAvailable || $isOwner || $isAdmin, 404);

        return view('listings.show', [
            'listing' => $listing->load(['images', 'seller.reviews', 'deviceModel.category', 'deviceModel.referenceProfile']),
            'isOwner' => $isOwner,
            'isAvailable' => $isAvailable,
            'isSaved' => $user && $user->savedListings()->whereKey($listing->id)->exists(),
            'isCompared' => $user && $user->comparedListings()->whereKey($listing->id)->exists(),
            'reportReasons' => ListingReport::REASONS,
        ]);
    }

    public function mine()
    {
        $listings = Auth::user()->listings()->with('images')->latest('id')->get();

        return view('listings.mine', [
            'listings' => $listings,
            'countByStatus' => $listings->countBy('status'),
        ]);
    }

    public function create()
    {
        return view('listings.create', $this->formOptions());
    }

    public function store(ListingRequest $request)
    {
        $listing = Auth::user()->listings()->create($request->safe()->except('images'));
        $this->savePhotos($listing, $request->file('images'));

        return redirect()->route('listings.show', $listing)
            ->with('pesan', 'The specs passed the check. Your listing is live.');
    }

    public function edit(DeviceListing $listing)
    {
        $this->authorize('update', $listing);

        return view('listings.edit', ['listing' => $listing] + $this->formOptions());
    }

    public function update(ListingRequest $request, DeviceListing $listing)
    {
        $listing->update($request->safe()->except('images'));

        if ($request->hasFile('images')) {
            $oldImages = $listing->images;
            $this->savePhotos($listing, $request->file('images'));
            $this->deletePhotos($oldImages);
        }

        return redirect()->route('listings.show', $listing)->with('pesan', 'Listing updated.');
    }

    public function destroy(DeviceListing $listing)
    {
        $this->authorize('delete', $listing);
        $listing->delete();

        return redirect()->route('listings.mine')->with('pesan', "{$listing->title} was deleted.");
    }

    private function formOptions(): array
    {
        return [
            'deviceModels' => DeviceModel::has('referenceProfile')->with('category')->orderBy('brand')->orderBy('name')->get(),
            'architectures' => DeviceReferenceProfile::ARCHITECTURES,
            'conditions' => DeviceListing::CONDITIONS,
        ];
    }

    private function savePhotos(DeviceListing $listing, array $photos): void
    {
        foreach ($photos as $photo) {
            $listing->images()->create(['path' => $photo->store('listings', 'public')]);
        }
    }

    private function deletePhotos(Collection $images): void
    {
        foreach ($images as $image) {
            // Several demo listings share one demo photo, so those files stay.
            if (! str_starts_with($image->path, 'listings/demo/')) {
                Storage::disk('public')->delete($image->path);
            }
            $image->delete();
        }
    }
}

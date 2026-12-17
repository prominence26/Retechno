<?php
namespace App\Services;

use App\Models\AuditLog;
use App\Models\DeviceListing;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ListingService
{
    public function __construct(private HardwareValidationService $validation, private GreenImpactCalculator $calculator) {}

    public function create(User $seller, array $data, array $images, bool $demo = false): DeviceListing
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($seller, $data, $images, $demo, &$paths) {
                $profile = $this->validation->validate($data, $demo);
                if (! $profile->device->category->enabled) {
                    throw ValidationException::withMessages(['hardware' => 'CATEGORY_UNAVAILABLE']);
                }
                $serial = trim($data['serial']);
                $fingerprint = hash_hmac('sha256', $profile->device->id.'|'.strtoupper($serial), config('app.key'));
                if (DeviceListing::where('serial_fingerprint', $fingerprint)->whereIn('status', ['active', 'reserved', 'suspended'])->exists()) {
                    throw ValidationException::withMessages(['hardware' => 'DEVICE_ALREADY_LISTED']);
                }

                $listing = $seller->listings()->create([
                    'device_reference_profile_id' => $profile->id, 'device_category_id' => $profile->device->device_category_id,
                    'title' => $data['title'], 'description' => $data['description'], 'condition' => $data['condition'], 'price' => $data['price'],
                    'serial' => $serial, 'serial_fingerprint' => $fingerprint, 'ram' => $data['ram'], 'storage' => $data['storage'],
                    'architecture' => $profile->architecture, 'battery_health' => $data['battery_health'],
                    'verification_status' => 'verified', 'status' => 'active', 'demo' => $demo,
                ]);
                $listing->ledger()->create($this->calculator->calculate($profile, (int) $data['battery_health']));
                $listing->history()->create(['status' => 'active', 'actor_id' => $seller->id]);

                foreach ($images as $index => $image) {
                    if ($demo && is_string($image)) {
                        $path = $image;
                    } else {
                        $path = app(SafeImage::class)->store($image, 'listings');
                        $paths[] = $path;
                    }
                    $listing->images()->create(['path' => $path, 'position' => $index]);
                }
                AuditLog::record($seller, 'listing.verified', $listing);
                return $listing;
            });
        } catch (\Throwable $failure) {
            app(SafeImage::class)->delete($paths);
            if ($failure instanceof ValidationException && isset($failure->errors()['hardware'])) {
                AuditLog::record($seller, 'listing.rejected', null, ['reasons' => $failure->errors()['hardware']]);
            }
            throw $failure;
        }
    }

    public function status(DeviceListing $listing, string $status, ?User $actor = null, ?string $channel = null): void
    {
        $listing->update(['status' => $status, 'sale_channel' => $channel]);
        $listing->history()->create(['status' => $status, 'actor_id' => $actor?->id]);
    }

    public function sellerStatus(DeviceListing $listing, User $seller, string $status): void
    {
        DB::transaction(function () use ($listing, $seller, $status) {
            if ($status === 'active') {
                \App\Models\DeviceModel::lockForUpdate()->findOrFail($listing->reference->device_model_id);
            }
            $locked = DeviceListing::lockForUpdate()->findOrFail($listing->id);
            $allowed = ['active' => ['archived', 'cancelled', 'sold'], 'archived' => ['active', 'cancelled']];
            if (! in_array($status, $allowed[$locked->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'That transition is unavailable.']);
            }
            if ($status === 'active' && ($locked->verification_status !== 'verified' || ! $locked->category->enabled
                || DeviceListing::where('serial_fingerprint', $locked->serial_fingerprint)->whereKeyNot($locked->id)
                    ->whereIn('status', ['active', 'reserved', 'suspended'])->exists())) {
                throw ValidationException::withMessages(['status' => 'This listing cannot be reactivated.']);
            }
            $this->status($locked, $status, $seller, $status === 'sold' ? 'direct' : null);
            AuditLog::record($seller, 'listing.status_changed', $locked, ['status' => $status]);
        });
    }

    public function revise(DeviceListing $listing, User $seller, array $details, array $images): void
    {
        $saved = [];
        try {
            $old = DB::transaction(function () use ($listing, $seller, $details, $images, &$saved) {
                $locked = DeviceListing::lockForUpdate()->findOrFail($listing->id);
                if (! in_array($locked->status, ['active', 'archived'], true)) {
                    throw ValidationException::withMessages(['status' => 'This listing can no longer be edited.']);
                }
                $locked->update($details);
                $old = [];
                if ($images) {
                    $old = $locked->images()->pluck('path')->reject(fn ($path) => str_starts_with($path, 'demo/'))->all();
                    $locked->images()->delete();
                    foreach ($images as $position => $image) {
                        $path = app(SafeImage::class)->store($image, 'listings');
                        $saved[] = $path;
                        $locked->images()->create(['path' => $path, 'position' => $position]);
                    }
                }
                AuditLog::record($seller, 'listing.updated', $locked);
                return $old;
            });
        } catch (\Throwable $failure) {
            app(SafeImage::class)->delete($saved);
            throw $failure;
        }
        app(SafeImage::class)->delete($old);
    }

    public function delete(DeviceListing $listing, User $seller): void
    {
        DB::transaction(function () use ($listing, $seller) {
            $locked = DeviceListing::lockForUpdate()->findOrFail($listing->id);
            if (! $locked->canBeDeleted()) {
                throw ValidationException::withMessages(['listing' => 'This listing cannot be deleted because of its status or order history.']);
            }

            if ($locked->status !== 'cancelled') {
                $this->status($locked, 'cancelled', $seller);
            }
            $locked->delete();
            AuditLog::record($seller, 'listing.deleted', $locked);
        });
    }
}

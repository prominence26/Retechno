<?php
namespace App\Services;

use App\Models\DeviceListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class Catalog
{
    public function listings(?User $user = null): Builder
    {
        return DeviceListing::query()->publiclyAvailable()
            ->with(['reference.device.brand', 'category', 'images', 'ledger',
                'seller' => fn ($q) => $q->withAvg('reviews', 'rating')])
            ->when($user, fn ($query) => $query->addSelect([
                'is_saved' => $this->pivot('saved_listings', $user),
                'is_compared' => $this->pivot('product_comparisons', $user),
            ]));
    }

    private function pivot(string $table, User $user)
    {
        return \Illuminate\Support\Facades\DB::table($table)->selectRaw('1')
            ->where('user_id', $user->id)->whereColumn("$table.device_listing_id", 'device_listings.id');
    }

    public function filter(Builder $query, array $filters): Builder
    {
        if ($filters['q'] ?? '') {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], strtolower($filters['q'])).'%';
            $query->where(function (Builder $q) use ($term) {
                $q->whereRaw("lower(title) like ? escape '!'", [$term])
                    ->orWhereRaw("lower(description) like ? escape '!'", [$term])
                    ->orWhereHas('category', fn ($category) => $category->whereRaw("lower(name) like ? escape '!'", [$term]))
                    ->orWhereHas('reference.device', fn ($model) => $model
                        ->whereRaw("lower(name) like ? escape '!'", [$term])
                        ->orWhereRaw("lower(identifier) like ? escape '!'", [$term])
                        ->orWhereHas('brand', fn ($brand) => $brand->whereRaw("lower(name) like ? escape '!'", [$term])));
            });
        }
        return $query
            ->when($filters['category'] ?? '', fn ($q, $slug) => $q->whereHas('category', fn ($cat) => $cat->where('slug', $slug)))
            ->when($filters['condition'] ?? '', fn ($q, $condition) => $q->where('condition', $condition))
            ->when(isset($filters['min_price']), fn ($q) => $q->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($q) => $q->where('price', '<=', $filters['max_price']))
            ->when(($filters['verification'] ?? '') === 'verified', fn ($q) => $q->where('demo', false))
            ->when(($filters['verification'] ?? '') === 'demo', fn ($q) => $q->where('demo', true));
    }

    public function sort(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'popular' => $query->orderByDesc('views')->orderByDesc('id'),
            default => $query->latest()->orderByDesc('id'),
        };
    }
}

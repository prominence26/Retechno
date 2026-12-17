<?php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'description' => $this->description,
            'condition' => $this->condition, 'price' => $this->price, 'status' => $this->status,
            'verification' => $this->demo ? 'demo' : $this->verification_status, 'demo' => $this->demo,
            'brand' => $this->reference->device->brand->name, 'model' => $this->reference->device->name,
            'model_identifier' => $this->reference->device->identifier,
            'category' => $this->category->name, 'category_slug' => $this->category->slug,
            'photos' => $this->images->map->url->values(),
            'seller' => ['id' => $this->seller->id, 'name' => $this->seller->name, 'username' => $this->seller->username,
                'rating' => $this->seller->reviews_avg_rating === null ? null : round((float) $this->seller->reviews_avg_rating, 1)],
            'ram' => $this->ram, 'storage' => $this->storage, 'architecture' => $this->architecture, 'battery_health' => $this->battery_health,
            'waste' => $this->ledger ? bcadd($this->ledger->waste_kg, '0.005', 2) : null,
            'co2' => $this->ledger ? bcadd($this->ledger->co2_kg, '0.005', 2) : null,
            'saved' => (bool) $this->is_saved, 'compared' => (bool) $this->is_compared,
            'conversation_count' => $this->conversations_count ?? 0,
            'conversation' => $this->relationLoaded('recentConversation') ? $this->recentConversation?->only('id', 'status') : null,
            'created_at' => $this->created_at->toDateString(),
        ];
    }
}

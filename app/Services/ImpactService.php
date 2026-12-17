<?php
namespace App\Services;

use App\Models\DeviceListing;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ImpactService
{
    private function eligible(bool $demo = false): Builder
    {
        $ranked = DB::table('order_items as item')
            ->join('orders as orders', 'orders.id', '=', 'item.order_id')
            ->join('payments as payment', 'payment.order_id', '=', 'orders.id')
            ->join('device_listings as listing', 'listing.id', '=', 'item.device_listing_id')
            ->join('environmental_ledgers as ledger', 'ledger.device_listing_id', '=', 'listing.id')
            ->where('item.status', 'completed')->whereNotNull('item.completed_at')
            ->where('payment.status', 'succeeded')->where('payment.simulated', $demo)->where('listing.demo', $demo)
            ->select('item.seller_id', 'orders.buyer_id', 'item.completed_at', 'listing.device_category_id', 'item.device_listing_id',
                'ledger.waste_kg', 'ledger.co2_kg')
            ->selectRaw('row_number() over (partition by listing.serial_fingerprint order by item.completed_at, item.id) as ranking');
        return DB::query()->fromSub($ranked, 'eligible')->where('ranking', 1);
    }

    public function totals(?int $userId = null, bool $demo = false): array
    {
        $query = $this->eligible($demo);
        $result = $query->when($userId, fn ($q) => $q->where(fn ($where) => $where->where('buyer_id', $userId)->orWhere('seller_id', $userId)))
            ->selectRaw('count(*) as transactions, coalesce(sum(waste_kg), 0) as waste, coalesce(sum(co2_kg), 0) as co2')->first();
        return [
            'transactions' => (int) $result->transactions, 'waste' => $this->display($result->waste), 'co2' => $this->display($result->co2),
            'sold' => $userId ? (clone $query)->where('seller_id', $userId)->count() : (int) $result->transactions,
            'bought' => $userId ? (clone $query)->where('buyer_id', $userId)->count() : (int) $result->transactions,
        ];
    }

    public function dashboard(?int $userId = null): array
    {
        $demo = DeploymentPreview::catalog();
        $totals = $this->totals($userId, $demo);

        if ($demo && $userId !== null && $totals['transactions'] === 0) {
            $userId = null;
            $totals = $this->totals(demo: true);
        }

        return ['impact' => $totals, 'impactDemo' => $demo, 'impactPersonal' => $userId !== null];
    }

    public function demoExample(): ?array
    {
        if (! DeploymentPreview::catalog()) return null;

        $listingId = $this->eligible(demo: true)->orderByDesc('completed_at')->orderByDesc('device_listing_id')->value('device_listing_id');
        if ($listingId === null) return null;

        $listing = DeviceListing::with('ledger')->find($listingId);
        $ledger = $listing?->ledger;
        $reference = $ledger?->reference_snapshot;
        if (! isset($reference['mass_kg'], $reference['production_co2_kg'], $reference['diversion_factor'],
            $reference['carbon_factor'], $reference['battery_health'])) return null;

        return [
            'title' => $listing->title,
            'mass' => $reference['mass_kg'],
            'productionCo2' => $reference['production_co2_kg'],
            'diversionFactor' => $reference['diversion_factor'],
            'carbonFactor' => $reference['carbon_factor'],
            'batteryHealth' => $reference['battery_health'],
            'waste' => $this->display($ledger->waste_kg),
            'co2' => $this->display($ledger->co2_kg),
        ];
    }

    public function breakdown(bool $demo = false): array
    {
        $direct = DeviceListing::where('sale_channel', 'direct')->where('status', 'sold')->where('demo', $demo)->count();
        $categories = $this->eligible($demo)->join('device_categories as category', 'category.id', '=', 'eligible.device_category_id')
            ->selectRaw('category.name as label, count(*) as transactions, sum(waste_kg) as waste, sum(co2_kg) as co2')
            ->groupBy('category.name')->orderByDesc('co2')->get();
        $period = DB::getDriverName() === 'pgsql' ? "to_char(completed_at, 'YYYY-MM')" : "strftime('%Y-%m', completed_at)";
        $months = $this->eligible($demo)->selectRaw("$period as label, count(*) as transactions, sum(waste_kg) as waste, sum(co2_kg) as co2")
            ->groupByRaw($period)->orderByDesc('label')->limit(24)->get();
        foreach ([$categories, $months] as $group) {
            foreach ($group as $row) {
                $row->waste = $this->display($row->waste);
                $row->co2 = $this->display($row->co2);
            }
        }
        return ['direct' => $direct, 'categories' => $categories, 'months' => $months];
    }

    public function leaderboard()
    {
        $contributions = $this->eligible()->selectRaw('buyer_id as member, waste_kg, co2_kg')
            ->unionAll($this->eligible()->selectRaw('seller_id as member, waste_kg, co2_kg'));
        return DB::query()->fromSub($contributions, 'contributions')
            ->join('user_profiles as profile', 'profile.user_id', '=', 'contributions.member')
            ->join('users as member', 'member.id', '=', 'contributions.member')
            ->where('profile.leaderboard', true)->where('member.demo', false)->whereNull('member.suspended_at')
            ->selectRaw('member.username as name, sum(waste_kg) as waste, sum(co2_kg) as co2')
            ->groupBy('member.username')->orderByDesc('co2')->orderBy('name')->limit(100)->get()
            ->map(fn ($row) => ['name' => $row->name, 'waste' => $this->display($row->waste), 'co2' => $this->display($row->co2)]);
    }

    private function display(string|float|int $number): string
    {
        return bcadd((string) $number, '0.005', 2);
    }
}

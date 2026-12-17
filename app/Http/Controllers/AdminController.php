<?php
namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DeviceCategory;
use App\Models\DeviceListing;
use App\Models\DeviceReferenceProfile;
use App\Models\ListingReport;
use App\Models\Order;
use App\Models\Payment;
use App\Models\SupportRequest;
use App\Models\User;
use App\Services\ImpactService;
use App\Services\ListingService;
use App\Services\ReferenceManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AdminController
{
    public function index(Request $request, ?string $section = null, ?ImpactService $impact = null)
    {
        $impact ??= app(ImpactService::class);
        $section ??= 'overview';
        $rows = match ($section) {
            'users' => User::latest('id')->paginate(25, ['id','name','username','email','role','suspended_at','demo']),
            'listings' => DeviceListing::latest('id')->paginate(25, ['id','title','status','verification_status','price','demo']),
            'references' => DeviceReferenceProfile::with('device.brand', 'device.category', 'source')->latest('id')->paginate(25),
            'categories' => DeviceCategory::orderBy('id')->paginate(25),
            'reports' => ListingReport::with('listing:id,title,status')->latest('id')->paginate(25),
            'orders' => Order::with('payment')->latest('id')->paginate(25),
            'payments' => Payment::latest('id')->paginate(25),
            'ledger' => DB::table('environmental_ledgers as e')->join('device_listings as l', 'l.id', '=', 'e.device_listing_id')
                ->latest('e.id')->paginate(25, ['e.id','l.title','l.demo','e.waste_kg','e.co2_kg','e.formula_version','e.reference_snapshot']),
            'support' => SupportRequest::latest('id')->paginate(25),
            'audit' => AuditLog::latest('id')->paginate(25),
            'overview' => null,
            default => abort(404),
        };
        return Inertia::render('Admin', ['section' => $section, 'rows' => $rows?->withQueryString(),
            'impact' => $section === 'overview' ? $impact->totals() : null,
            'breakdown' => $section === 'overview' ? $impact->breakdown() : null,
            'categories' => $section === 'references' ? DeviceCategory::orderBy('name')->pluck('slug') : [],
            'columns' => ReferenceManager::COLUMNS,
            'preview' => $section === 'references' ? $request->session()->get('reference_preview', []) : [],
            'stats' => $section === 'overview' ? [
                'Registered users' => User::where('demo', false)->count(),
                'Active sellers' => User::where('demo', false)->where('role', 'seller')->whereNull('suspended_at')->whereHas('listings', fn ($q) => $q->where('status', 'active'))->count(),
                'Active listings' => DeviceListing::where('demo', false)->where('status', 'active')->count(),
                'Verified listings' => DeviceListing::where('demo', false)->where('verification_status', 'verified')->count(),
                'Rejected attempts' => AuditLog::where('action', 'listing.rejected')->count(),
                'Completed orders' => Order::where('status', 'completed')->whereHas('payment', fn ($q) => $q->where('simulated', false)->where('status', 'succeeded'))->count(),
                'Platform-processed volume (IDR)' => Payment::where('simulated', false)->where('status', 'succeeded')->sum('amount'),
                'Categories' => DeviceCategory::where('enabled', true)->count(),
            ] : []]);
    }

    public function user(Request $request, User $member)
    {
        abort_if($member->role === 'admin', 403);
        $data = $request->validate(['suspend' => 'required|boolean']);
        DB::transaction(function () use ($request, $member, $data) {
            $member->forceFill(['suspended_at' => $data['suspend'] ? now() : null])->save();
            if ($data['suspend']) DB::table('sessions')->where('user_id', $member->id)->delete();
            AuditLog::record($request->user(), $data['suspend'] ? 'user.suspended' : 'user.reinstated', $member);
        });
        return back()->with('success', 'Account status updated.');
    }

    public function listing(Request $request, DeviceListing $listing, ListingService $service)
    {
        $data = $request->validate(['status' => 'required|in:active,suspended']);
        DB::transaction(function () use ($request, $listing, $service, $data) {
            $locked = DeviceListing::lockForUpdate()->findOrFail($listing->id);
            $expected = $data['status'] === 'suspended' ? 'active' : 'suspended';
            if ($locked->status !== $expected) throw ValidationException::withMessages(['status' => 'This listing cannot change to that status.']);
            $service->status($locked, $data['status'], $request->user());
            AuditLog::record($request->user(), 'listing.moderated', $locked, $data);
        });
        return back()->with('success', 'Listing moderation saved.');
    }

    public function category(Request $request, ?DeviceCategory $category = null)
    {
        $data = $request->validate(['name' => 'required|string|max:60', 'enabled' => 'required|boolean']);
        $category ??= new DeviceCategory;
        if (! $category->exists) {
            $slug = Str::slug($data['name']);
            if (! $slug || DeviceCategory::where('slug', $slug)->exists()) throw ValidationException::withMessages(['name' => 'Choose a unique category name.']);
            $data['slug'] = $slug;
        }
        DB::transaction(function () use ($request, $category, $data) {
            $category->fill($data)->save();
            AuditLog::record($request->user(), 'category.saved', $category);
        });
        return back()->with('success', 'Category saved.');
    }

    public function reference(Request $request, ReferenceManager $references)
    {
        $request->validate(['attested' => 'accepted']);
        $references->save($request->user(), $references->validate($request->only(ReferenceManager::COLUMNS)));
        return back()->with('success', 'Reference published.');
    }

    public function deactivate(Request $request, DeviceReferenceProfile $profile)
    {
        DB::transaction(function () use ($request, $profile) {
            DeviceReferenceProfile::whereKey($profile->id)->update(['active' => false]);
            AuditLog::record($request->user(), 'reference.deactivated', $profile);
        });
        return back()->with('success', 'Reference disabled for new submissions.');
    }

    public function preview(Request $request, ReferenceManager $references)
    {
        $data = $request->validate(['csv' => 'required|file|mimes:csv,txt|max:512']);
        $request->session()->put('reference_preview', $references->preview($data['csv']));
        return back();
    }

    public function import(Request $request, ReferenceManager $references)
    {
        $request->validate(['attested' => 'accepted']);
        $rows = collect($request->session()->get('reference_preview', []));
        if ($rows->isEmpty() || $rows->contains(fn ($row) => $row['errors'])) {
            throw ValidationException::withMessages(['csv' => 'Preview a file with no invalid rows before importing.']);
        }
        DB::transaction(function () use ($request, $references, $rows) {
            foreach ($rows as $row) $references->save($request->user(), $row['data']);
        });
        $request->session()->forget('reference_preview');
        return back()->with('success', 'Reference profiles imported.');
    }

    public function report(Request $request, ListingReport $report)
    {
        $data = $request->validate(['status' => 'required|in:open,reviewed,dismissed']);
        DB::transaction(function () use ($request, $report, $data) {
            $report->update($data);
            AuditLog::record($request->user(), 'report.reviewed', $report, $data);
        });
        return back()->with('success', 'Report updated.');
    }

    public function support(Request $request, SupportRequest $ticket)
    {
        $data = $request->validate(['status' => 'required|in:open,resolved', 'reply' => 'required|string|max:3500']);
        DB::transaction(function () use ($request, $ticket, $data) {
            $ticket->update($data);
            AuditLog::record($request->user(), 'support.replied', $ticket);
        });
        return back()->with('success', 'Support response saved.');
    }
}

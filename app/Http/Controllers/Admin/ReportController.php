<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ListingReport;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports.index', [
            'reports' => ListingReport::with(['listing', 'reporter'])->latest('id')->paginate(20),
            'reasons' => ListingReport::REASONS,
        ]);
    }

    public function update(Request $request, ListingReport $report)
    {
        $validated = $request->validate(['status' => 'required|in:open,reviewed,dismissed']);

        $report->update($validated);

        return back()->with('pesan', "Report marked as {$report->status}.");
    }
}

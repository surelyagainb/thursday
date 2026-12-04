<?php

namespace App\Http\Controllers;

use App\Models\Concern;
use App\Models\Ordinance;
use Illuminate\Http\Request;

class GuestPortalController extends Controller
{
    public function overview()
    {
        if (auth()->check()) {
            return redirect()->route(auth()->user()->homeRoute());
        }

        $concerns = Concern::query()->whereNull('canonical_concern_id');
        $stats = [
            'public_concerns' => (clone $concerns)->count(),
            'ordinances' => Ordinance::visibleToCitizens()->count(),
        ];
        $recentConcerns = (clone $concerns)
            ->select(['categories', 'barangay', 'submitted_at', 'reviewed_at', 'resolved_at'])
            ->latest('submitted_at')
            ->limit(6)
            ->get();

        return view('guest.overview', compact('stats', 'recentConcerns'));
    }

    public function track(Request $request)
    {
        if ($request->user()) {
            return redirect()->route($request->user()->homeRoute());
        }

        $recentConcerns = Concern::query()
            ->whereNull('canonical_concern_id')
            ->select(['categories', 'barangay', 'submitted_at', 'reviewed_at', 'resolved_at'])
            ->latest('submitted_at')
            ->paginate(10)
            ->withQueryString();

        return view('guest.track', compact('recentConcerns'));
    }
}

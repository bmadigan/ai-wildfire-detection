<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Asset;
use App\Models\EventIdx;
use App\Models\EventRaw;
use App\Models\Run;
use App\Models\Vector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $stats = [
            'total_events_raw' => EventRaw::count(),
            'total_events_indexed' => EventIdx::count(),
            'total_vectors' => Vector::count(),
            'total_assets' => Asset::count(),
            'total_alerts' => Alert::count(),
            'alerts_high' => Alert::where('severity', 'high')->count(),
            'alerts_med' => Alert::where('severity', 'med')->count(),
            'alerts_low' => Alert::where('severity', 'low')->count(),
        ];

        $recentRuns = Run::orderBy('started_at', 'desc')
            ->limit(10)
            ->get();

        $recentAlerts = Alert::with(['eventIdx', 'asset'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $activeAssets = Asset::where('active', true)->count();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentRuns' => $recentRuns,
            'recentAlerts' => $recentAlerts,
            'activeAssets' => $activeAssets,
        ]);
    }

    public function runDemo(): RedirectResponse
    {
        try {
            Artisan::call('demo:run');

            return redirect()
                ->route('dashboard')
                ->with('success', 'Demo started successfully! The event pipeline is now processing.');
        } catch (\Exception $e) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Failed to run demo: '.$e->getMessage());
        }
    }
}

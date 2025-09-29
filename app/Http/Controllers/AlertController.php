<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Alert;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlertController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Alert::with(['eventIdx', 'asset']);

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('asset_id')) {
            $query->where('asset_id', $request->asset_id);
        }

        $alerts = $query->orderBy('created_at', 'desc')
            ->paginate(50);

        return Inertia::render('Alerts/Index', [
            'alerts' => $alerts,
            'filters' => $request->only(['severity', 'asset_id']),
        ]);
    }

    public function show(Alert $alert): Response
    {
        $alert->load(['eventIdx.eventRaw', 'asset']);

        return Inertia::render('Alerts/Show', [
            'alert' => $alert,
        ]);
    }
}

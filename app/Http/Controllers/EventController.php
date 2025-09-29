<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\EventIdx;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $query = EventIdx::with('eventRaw');

        if ($request->filled('quality_bucket')) {
            $query->where('quality_bucket', $request->quality_bucket);
        }

        if ($request->filled('geohash')) {
            $query->where('geohash5', 'like', $request->geohash.'%');
        }

        $events = $query->orderBy('indexed_at', 'desc')
            ->paginate(50);

        return Inertia::render('Events/Index', [
            'events' => $events,
            'filters' => $request->only(['quality_bucket', 'geohash']),
        ]);
    }

    public function show(EventIdx $event): Response
    {
        $event->load(['eventRaw', 'vector', 'alerts.asset']);

        return Inertia::render('Events/Show', [
            'event' => $event,
        ]);
    }
}

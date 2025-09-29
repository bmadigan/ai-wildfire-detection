<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function index(): Response
    {
        $assets = Asset::with('alerts')
            ->withCount('alerts')
            ->orderBy('name')
            ->get();

        return Inertia::render('Assets/Index', [
            'assets' => $assets,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Assets/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
            'radius_km_default' => 'required|numeric|min:1',
            'category' => 'required|in:park,substation,depot,other',
            'contact_email' => 'required|email',
            'active' => 'boolean',
        ]);

        Asset::create($validated);

        return redirect()->route('assets.index')
            ->with('success', 'Asset created successfully');
    }

    public function show(Asset $asset): Response
    {
        $asset->load(['alerts' => function ($query) {
            $query->orderBy('created_at', 'desc')->limit(20);
        }]);

        return Inertia::render('Assets/Show', [
            'asset' => $asset,
        ]);
    }

    public function edit(Asset $asset): Response
    {
        return Inertia::render('Assets/Edit', [
            'asset' => $asset,
        ]);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
            'radius_km_default' => 'required|numeric|min:1',
            'category' => 'required|in:park,substation,depot,other',
            'contact_email' => 'required|email',
            'active' => 'boolean',
        ]);

        $asset->update($validated);

        return redirect()->route('assets.index')
            ->with('success', 'Asset updated successfully');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        $asset->delete();

        return redirect()->route('assets.index')
            ->with('success', 'Asset deleted successfully');
    }
}

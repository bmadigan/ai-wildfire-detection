<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Vectors\EmbedText;
use App\Actions\Vectors\SearchVectors;
use App\Models\Vector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VectorController extends Controller
{
    public function __construct(
        protected EmbedText $embedText,
        protected SearchVectors $searchVectors
    ) {}

    public function index(Request $request): Response
    {
        $stats = [
            'total_vectors' => Vector::count(),
            'instrument_distribution' => DB::table('vectors')
                ->select('meta_json->instrument as instrument', DB::raw('COUNT(*) as count'))
                ->groupBy('meta_json->instrument')
                ->get()
                ->pluck('count', 'instrument')
                ->toArray(),
            'satellite_distribution' => DB::table('vectors')
                ->select('meta_json->satellite as satellite', DB::raw('COUNT(*) as count'))
                ->groupBy('meta_json->satellite')
                ->get()
                ->pluck('count', 'satellite')
                ->toArray(),
        ];

        $searchResults = null;

        if ($request->filled('query')) {
            try {
                // Embed the search query
                $queryVector = $this->embedText->run($request->query('query'));

                // Search for similar vectors
                $topK = (int) $request->query('top_k', 10);
                $results = $this->searchVectors->run($queryVector, $topK);

                // Load event details for results
                $searchResults = $results->map(function ($result) {
                    $vector = Vector::with('eventIdx.eventRaw')
                        ->find($result['id']);

                    if (! $vector) {
                        return null;
                    }

                    return [
                        'vector_id' => $vector->id,
                        'event_id' => $vector->source_event_id,
                        'source_text' => $vector->source_text,
                        'similarity' => $result['similarity'] ?? 0,
                        'meta_json' => $vector->meta_json,
                        'event_data' => $vector->eventIdx ? [
                            'id' => $vector->eventIdx->id,
                            'quality_bucket' => $vector->eventIdx->quality_bucket,
                            'geohash5' => $vector->eventIdx->geohash5,
                            'acq_timestamp' => $vector->eventIdx->eventRaw?->acq_timestamp,
                            'confidence_num' => $vector->eventIdx->eventRaw?->confidence_num,
                            'frp' => $vector->eventIdx->eventRaw?->frp,
                        ] : null,
                    ];
                })->filter()->values();
            } catch (\Exception $e) {
                $searchResults = ['error' => $e->getMessage()];
            }
        }

        return Inertia::render('Vectors/Index', [
            'stats' => $stats,
            'searchResults' => $searchResults,
            'query' => $request->query('query'),
            'topK' => $request->query('top_k', 10),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Vectors;

use App\Services\SqliteVecService;
use Illuminate\Support\Collection;

/**
 * SearchVectors Action
 *
 * Performs semantic similarity search over vector embeddings.
 */
class SearchVectors
{
    public function __construct(
        protected SqliteVecService $vecService
    ) {}

    /**
     * Search for similar vectors using semantic similarity.
     *
     * @param  array<int, float>  $queryVector
     * @return Collection<int, array{id: int, source_event_id: int, source_text: string, similarity: float, metadata: array}>
     */
    public function run(array $queryVector, int $topK = 10): Collection
    {
        $results = $this->vecService->searchVectors($queryVector, $topK);

        return collect($results);
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Vector;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * SqliteVecService
 *
 * Handles vector storage and similarity search using sqlite-vec extension.
 */
class SqliteVecService
{
    /**
     * Store a vector embedding for an event.
     *
     * @param  array<int, float>  $embedding
     * @param  array<string, mixed>  $metadata
     */
    public function storeVector(int $eventId, string $sourceText, array $embedding, array $metadata): int
    {
        $packedEmbedding = $this->packEmbedding($embedding);

        $vector = Vector::create([
            'source_event_id' => $eventId,
            'source_text' => $sourceText,
            'embedding' => $packedEmbedding,
            'meta_json' => $metadata,
            'indexed_at' => Carbon::now(),
        ]);

        return $vector->id;
    }

    /**
     * Search for similar vectors using cosine similarity.
     *
     * @param  array<int, float>  $queryVector
     * @return array<int, array{id: int, source_event_id: int, source_text: string, similarity: float, metadata: array<string, mixed>}>
     */
    public function searchVectors(array $queryVector, int $topK = 10): array
    {
        try {
            $packedQuery = $this->packEmbedding($queryVector);

            // Use sqlite-vec for cosine similarity search
            // Note: The actual SQL syntax depends on the sqlite-vec extension API
            // This is a placeholder implementation that may need adjustment
            $results = DB::select('
                SELECT
                    v.id,
                    v.source_event_id,
                    v.source_text,
                    v.meta_json,
                    vec_distance_cosine(v.embedding, ?) as distance
                FROM vectors v
                ORDER BY distance ASC
                LIMIT ?
            ', [$packedQuery, $topK]);

            return array_map(function ($row) {
                return [
                    'id' => $row->id,
                    'source_event_id' => $row->source_event_id,
                    'source_text' => $row->source_text,
                    'similarity' => 1.0 - $row->distance, // Convert distance to similarity
                    'metadata' => json_decode($row->meta_json, true),
                ];
            }, $results);
        } catch (\Exception $e) {
            // Fallback: sqlite-vec extension not available
            // Return empty results - alerts will generate without RAG context
            if (str_contains($e->getMessage(), 'vec_distance_cosine') || str_contains($e->getMessage(), 'not authorized')) {
                \Log::debug('Vector similarity search skipped (sqlite-vec not available), continuing without RAG context');

                return [];
            }

            // Re-throw other exceptions
            throw $e;
        }
    }

    /**
     * Pack an embedding array into binary format for storage.
     *
     * @param  array<int, float>  $floats
     */
    public function packEmbedding(array $floats): string
    {
        return pack('f*', ...$floats);
    }

    /**
     * Unpack a binary embedding back into float array.
     */
    public function unpackEmbedding(string $blob): array
    {
        $unpacked = unpack('f*', $blob);

        return $unpacked !== false ? array_values($unpacked) : [];
    }

    /**
     * Get vector dimensions from a stored vector.
     */
    public function getVectorDimensions(int $vectorId): ?int
    {
        $vector = Vector::find($vectorId);

        if ($vector === null) {
            return null;
        }

        $unpacked = $this->unpackEmbedding($vector->embedding);

        return count($unpacked);
    }

    /**
     * Count total vectors in the database.
     */
    public function countVectors(): int
    {
        return Vector::count();
    }

    /**
     * Get vector statistics grouped by metadata fields.
     *
     * @return array<string, array<string, int>>
     */
    public function getVectorStats(): array
    {
        $vectors = Vector::all();

        $stats = [
            'total' => $vectors->count(),
            'by_instrument' => [],
            'by_satellite' => [],
        ];

        foreach ($vectors as $vector) {
            $meta = $vector->meta_json;

            if (isset($meta['instrument'])) {
                $instrument = $meta['instrument'];
                $stats['by_instrument'][$instrument] = ($stats['by_instrument'][$instrument] ?? 0) + 1;
            }

            if (isset($meta['satellite'])) {
                $satellite = $meta['satellite'];
                $stats['by_satellite'][$satellite] = ($stats['by_satellite'][$satellite] ?? 0) + 1;
            }
        }

        return $stats;
    }
}

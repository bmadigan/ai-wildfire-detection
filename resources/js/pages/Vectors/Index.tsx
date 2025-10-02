import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

interface SearchResult {
    vector_id: number;
    event_id: number;
    source_text: string;
    similarity: number;
    meta_json: any;
    event_data: {
        id: number;
        quality_bucket: string;
        geohash5: string;
        acq_timestamp: string;
        confidence_num: number;
        frp: number;
    };
}

interface VectorsIndexProps {
    stats: {
        total_vectors: number;
        instrument_distribution: Record<string, number>;
        satellite_distribution: Record<string, number>;
    };
    searchResults: SearchResult[] | { error: string } | null;
    query?: string;
    topK?: number;
}

export default function VectorsIndex({ stats, searchResults, query = '', topK = 10 }: VectorsIndexProps) {
    const [searchQuery, setSearchQuery] = useState(query);
    const [searchTopK, setSearchTopK] = useState(topK.toString());

    function handleSearch(e: FormEvent) {
        e.preventDefault();
        router.get('/vectors', {
            query: searchQuery,
            top_k: searchTopK,
        }, {
            preserveState: true,
        });
    }

    const isError = searchResults && 'error' in searchResults;
    const results = !isError && searchResults ? searchResults : [];

    return (
        <AppLayout>
            <Head title="Vectors & RAG" />

            <div className="mb-8">
                <h2 className="text-2xl font-bold text-gray-900">Vector Embeddings & RAG Search</h2>
                <p className="mt-1 text-sm text-gray-600">
                    Semantic search over fire detection event explanations
                </p>
            </div>

            {/* Stats Cards */}
            <div className="grid grid-cols-1 gap-5 sm:grid-cols-3 mb-8">
                <div className="overflow-hidden rounded-lg bg-white px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-gray-500">Total Vectors</dt>
                    <dd className="mt-1 text-3xl font-semibold tracking-tight text-gray-900">
                        {stats.total_vectors.toLocaleString()}
                    </dd>
                </div>
                <div className="overflow-hidden rounded-lg bg-white px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-gray-500">Instruments</dt>
                    <dd className="mt-1 text-sm text-gray-900">
                        {Object.entries(stats.instrument_distribution).map(([instrument, count]) => (
                            <div key={instrument} className="flex justify-between">
                                <span>{instrument || 'Unknown'}:</span>
                                <span className="font-semibold">{count}</span>
                            </div>
                        ))}
                        {Object.keys(stats.instrument_distribution).length === 0 && (
                            <span className="text-gray-500">No data</span>
                        )}
                    </dd>
                </div>
                <div className="overflow-hidden rounded-lg bg-white px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-gray-500">Satellites</dt>
                    <dd className="mt-1 text-sm text-gray-900">
                        {Object.entries(stats.satellite_distribution).map(([satellite, count]) => (
                            <div key={satellite} className="flex justify-between">
                                <span>{satellite || 'Unknown'}:</span>
                                <span className="font-semibold">{count}</span>
                            </div>
                        ))}
                        {Object.keys(stats.satellite_distribution).length === 0 && (
                            <span className="text-gray-500">No data</span>
                        )}
                    </dd>
                </div>
            </div>

            {/* Semantic Search */}
            <div className="bg-white shadow rounded-lg mb-8">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Semantic Search</h3>
                    <form onSubmit={handleSearch} className="space-y-4">
                        <div>
                            <label htmlFor="query" className="block text-sm font-medium text-gray-700">
                                Search Query
                            </label>
                            <input
                                type="text"
                                id="query"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="e.g., MODIS satellite detection, high confidence wildfire, VIIRS instrument..."
                                className="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            />
                            <p className="mt-1 text-xs text-gray-500">
                                Enter text to find similar fire detection events based on semantic meaning
                            </p>
                        </div>
                        <div className="flex items-end gap-x-4">
                            <div className="flex-1">
                                <label htmlFor="top_k" className="block text-sm font-medium text-gray-700">
                                    Top K Results
                                </label>
                                <input
                                    type="number"
                                    id="top_k"
                                    min="1"
                                    max="50"
                                    value={searchTopK}
                                    onChange={(e) => setSearchTopK(e.target.value)}
                                    className="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                                />
                            </div>
                            <button
                                type="submit"
                                className="rounded-md bg-blue-600 px-6 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500"
                            >
                                Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {/* Search Results */}
            {isError && (
                <div className="bg-red-50 border border-red-200 rounded-lg p-4 mb-8">
                    <h3 className="text-sm font-medium text-red-800 mb-2">Search Error</h3>
                    <p className="text-sm text-red-700">{(searchResults as any).error}</p>
                </div>
            )}

            {results.length > 0 && (
                <div className="bg-white shadow rounded-lg">
                    <div className="px-4 py-5 sm:p-6">
                        <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">
                            Search Results ({results.length})
                        </h3>
                        <div className="space-y-4">
                            {results.map((result) => (
                                <div
                                    key={result.vector_id}
                                    className="border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition-colors"
                                >
                                    <div className="flex items-start justify-between mb-2">
                                        <div className="flex items-center gap-x-3">
                                            <Link
                                                href={`/events/${result.event_id}`}
                                                className="text-sm font-semibold text-blue-600 hover:text-blue-900"
                                            >
                                                Event #{result.event_id}
                                            </Link>
                                            {result.event_data && (
                                                <span
                                                    className={`inline-flex rounded-full px-2 py-1 text-xs font-semibold ${
                                                        result.event_data.quality_bucket === 'high'
                                                            ? 'bg-green-100 text-green-800'
                                                            : result.event_data.quality_bucket === 'med'
                                                            ? 'bg-yellow-100 text-yellow-800'
                                                            : 'bg-red-100 text-red-800'
                                                    }`}
                                                >
                                                    {result.event_data.quality_bucket}
                                                </span>
                                            )}
                                        </div>
                                        <span className="inline-flex rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800">
                                            {(result.similarity * 100).toFixed(1)}% similarity
                                        </span>
                                    </div>
                                    <p className="text-sm text-gray-900 mb-3">{result.source_text}</p>
                                    {result.event_data && (
                                        <div className="grid grid-cols-2 gap-x-4 gap-y-2 text-xs text-gray-600 sm:grid-cols-4">
                                            <div>
                                                <span className="font-medium">Confidence:</span> {result.event_data.confidence_num}%
                                            </div>
                                            <div>
                                                <span className="font-medium">FRP:</span> {result.event_data.frp.toFixed(2)} MW
                                            </div>
                                            <div>
                                                <span className="font-medium">Geohash:</span> {result.event_data.geohash5}
                                            </div>
                                            <div>
                                                <span className="font-medium">Time:</span>{' '}
                                                {new Date(result.event_data.acq_timestamp).toLocaleDateString()}
                                            </div>
                                        </div>
                                    )}
                                    {result.meta_json && (
                                        <div className="mt-2 text-xs text-gray-500">
                                            {result.meta_json.instrument && (
                                                <span className="mr-3">
                                                    <span className="font-medium">Instrument:</span> {result.meta_json.instrument}
                                                </span>
                                            )}
                                            {result.meta_json.satellite && (
                                                <span>
                                                    <span className="font-medium">Satellite:</span> {result.meta_json.satellite}
                                                </span>
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            {query && results.length === 0 && !isError && (
                <div className="bg-gray-50 border border-gray-200 rounded-lg p-8 text-center">
                    <p className="text-sm text-gray-500">No results found. Try a different search query.</p>
                </div>
            )}

            {/* Info Box */}
            <div className="mt-8">
                <InfoBox>
                    <p className="font-medium text-gray-900 mb-1">About This Page</p>
                    <p>
                        This page displays vector embeddings and provides semantic search functionality for RAG (Retrieval-Augmented Generation). Each fire detection event has a text description that is converted into a 384-dimensional vector embedding using Python. The stats cards show the total number of vectors and distribution across instruments and satellites. The Semantic Search form allows you to search for similar fire events by entering a text query - the system will convert your query to a vector embedding and find the most similar historical events using cosine similarity. This RAG search is used when generating alerts to provide contextual information from similar past fire events. The Top K parameter controls how many similar results to return (1-50). Try queries like "high confidence MODIS detection" or "VIIRS nighttime fire" to see how semantic search works.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head, Link } from '@inertiajs/react';

interface EventRaw {
    id: number;
    acq_timestamp: string;
    lat: number;
    lon: number;
    satellite: string;
    instrument: string;
    confidence_num: number;
    frp: number;
}

interface EventIdx {
    id: number;
    geohash5: string;
    quality_bucket: string;
    event_raw: EventRaw;
}

interface Asset {
    id: number;
    name: string;
    category: string;
    lat: number;
    lon: number;
}

interface Alert {
    id: number;
    event_id: number;
    asset_id: number;
    severity: string;
    distance_km: number;
    explanation_text: string;
    citations_json: any[];
    structured_json: any;
    groundedness_score: number;
    sent_at: string | null;
    send_error: string | null;
    tokens_in: number;
    tokens_out: number;
    llm_latency_ms: number;
    created_at: string;
    event_idx: EventIdx;
    asset: Asset;
}

interface AlertShowProps {
    alert: Alert;
}

export default function AlertShow({ alert }: AlertShowProps) {
    const totalTokens = alert.tokens_in + alert.tokens_out;
    const estimatedCost = (totalTokens / 1000) * 0.001; // Very rough estimate

    return (
        <AppLayout>
            <Head title={`Alert: ${alert.id}`} />

            <div className="mb-8 flex items-center justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-gray-900">Wildfire Alert #{alert.id}</h2>
                    <p className="mt-1 text-sm text-gray-600">
                        Generated alert for {alert.asset.name}
                    </p>
                </div>
                <Link
                    href="/alerts"
                    className="rounded-md bg-gray-200 px-4 py-2 text-sm font-semibold text-gray-900 shadow-sm hover:bg-gray-300"
                >
                    Back to List
                </Link>
            </div>

            {/* Alert Summary */}
            <div className="bg-white shadow rounded-lg mb-8">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Alert Summary</h3>
                    <dl className="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-3">
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Severity</dt>
                            <dd className="mt-1 text-sm">
                                <span
                                    className={`inline-flex rounded-full px-3 py-1 text-sm font-semibold ${
                                        alert.severity === 'high'
                                            ? 'bg-red-100 text-red-800'
                                            : alert.severity === 'med'
                                            ? 'bg-yellow-100 text-yellow-800'
                                            : 'bg-blue-100 text-blue-800'
                                    }`}
                                >
                                    {alert.severity.toUpperCase()}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Distance to Asset</dt>
                            <dd className="mt-1 text-sm text-gray-900">{alert.distance_km.toFixed(2)} km</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Groundedness Score</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {alert.groundedness_score ? (alert.groundedness_score * 100).toFixed(1) + '%' : 'N/A'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Asset</dt>
                            <dd className="mt-1 text-sm">
                                <Link
                                    href={`/assets/${alert.asset.id}`}
                                    className="text-blue-600 hover:text-blue-900"
                                >
                                    {alert.asset.name} ({alert.asset.category})
                                </Link>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Detection Event</dt>
                            <dd className="mt-1 text-sm">
                                <Link
                                    href={`/events/${alert.event_id}`}
                                    className="text-blue-600 hover:text-blue-900"
                                >
                                    Event #{alert.event_id}
                                </Link>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Created</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {new Date(alert.created_at).toLocaleString()}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Email Status</dt>
                            <dd className="mt-1 text-sm">
                                {alert.sent_at ? (
                                    <span className="inline-flex rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-800">
                                        Sent {new Date(alert.sent_at).toLocaleString()}
                                    </span>
                                ) : alert.send_error ? (
                                    <span className="inline-flex rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-800">
                                        Failed: {alert.send_error}
                                    </span>
                                ) : (
                                    <span className="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-800">
                                        Pending
                                    </span>
                                )}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            {/* Alert Narrative */}
            <div className="bg-white shadow rounded-lg mb-8">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Alert Narrative</h3>
                    <div className="prose prose-sm max-w-none text-gray-900 whitespace-pre-wrap">
                        {alert.explanation_text}
                    </div>
                </div>
            </div>

            {/* Citations */}
            {alert.citations_json && alert.citations_json.length > 0 && (
                <div className="bg-white shadow rounded-lg mb-8">
                    <div className="px-4 py-5 sm:p-6">
                        <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Citations</h3>
                        <div className="flex flex-wrap gap-2">
                            {alert.citations_json.map((citation: any, index: number) => (
                                <Link
                                    key={index}
                                    href={`/events/${citation.event_id || citation.id}`}
                                    className="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 hover:bg-blue-200"
                                >
                                    <span className="mr-1">📌</span>
                                    Event #{citation.event_id || citation.id}
                                    {citation.confidence_num && (
                                        <span className="ml-1 text-xs">
                                            ({citation.confidence_num}% conf)
                                        </span>
                                    )}
                                </Link>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            {/* Structured Data */}
            {alert.structured_json && (
                <div className="bg-white shadow rounded-lg mb-8">
                    <div className="px-4 py-5 sm:p-6">
                        <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Structured Alert Data</h3>
                        <pre className="rounded bg-gray-50 p-4 text-xs overflow-x-auto">
                            {JSON.stringify(alert.structured_json, null, 2)}
                        </pre>
                    </div>
                </div>
            )}

            {/* Event Details */}
            <div className="bg-white shadow rounded-lg mb-8">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Detection Event Details</h3>
                    <dl className="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Acquisition Time</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {new Date(alert.event_idx.event_raw.acq_timestamp).toLocaleString()}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Quality Bucket</dt>
                            <dd className="mt-1 text-sm">
                                <span
                                    className={`inline-flex rounded-full px-2 py-1 text-xs font-semibold ${
                                        alert.event_idx.quality_bucket === 'high'
                                            ? 'bg-green-100 text-green-800'
                                            : alert.event_idx.quality_bucket === 'med'
                                            ? 'bg-yellow-100 text-yellow-800'
                                            : 'bg-red-100 text-red-800'
                                    }`}
                                >
                                    {alert.event_idx.quality_bucket}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Location</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {alert.event_idx.event_raw.lat.toFixed(6)}, {alert.event_idx.event_raw.lon.toFixed(6)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Geohash</dt>
                            <dd className="mt-1 text-sm text-gray-900">{alert.event_idx.geohash5}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Confidence</dt>
                            <dd className="mt-1 text-sm text-gray-900">{alert.event_idx.event_raw.confidence_num}%</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">FRP</dt>
                            <dd className="mt-1 text-sm text-gray-900">{alert.event_idx.event_raw.frp.toFixed(2)} MW</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Satellite/Instrument</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {alert.event_idx.event_raw.satellite} / {alert.event_idx.event_raw.instrument}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            {/* LLM Performance Metrics */}
            <div className="bg-white shadow rounded-lg">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">LLM Performance Metrics</h3>
                    <dl className="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-4">
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Input Tokens</dt>
                            <dd className="mt-1 text-sm text-gray-900">{alert.tokens_in.toLocaleString()}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Output Tokens</dt>
                            <dd className="mt-1 text-sm text-gray-900">{alert.tokens_out.toLocaleString()}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Latency</dt>
                            <dd className="mt-1 text-sm text-gray-900">{alert.llm_latency_ms.toLocaleString()} ms</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Estimated Cost</dt>
                            <dd className="mt-1 text-sm text-gray-900">${estimatedCost.toFixed(4)}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {/* Info Box */}
            <div className="mt-8">
                <InfoBox>
                    <p className="font-medium text-gray-900 mb-1">About This Page</p>
                    <p>
                        This page displays detailed information about a single wildfire alert. The Alert Summary shows severity classification, distance to the asset, and groundedness score (quality metric for citation accuracy). The Alert Narrative contains the template-based explanation of the fire threat with embedded citations. The Citations section links to the fire detection events referenced in the narrative, enabling traceability and verification. The Structured Alert Data provides machine-readable alert information. The Detection Event Details shows the raw satellite telemetry that triggered this alert. Performance Metrics track the computational resources used for alert generation, including token counts and processing latency.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
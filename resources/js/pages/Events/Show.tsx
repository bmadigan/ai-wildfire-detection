import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head, Link } from '@inertiajs/react';

interface EventRaw {
    id: number;
    source_key: string;
    filename: string;
    row_number: number;
    acq_timestamp: string;
    lat: number;
    lon: number;
    satellite: string;
    instrument: string;
    version: string;
    confidence_num: number;
    frp: number;
    daynight: string;
    misc_json: any;
    ingested_at: string;
}

interface Vector {
    id: number;
    source_text: string;
    meta_json: any;
    indexed_at: string;
}

interface Alert {
    id: number;
    severity: string;
    distance_km: number;
    asset: {
        id: number;
        name: string;
    };
    created_at: string;
}

interface EventIdx {
    id: number;
    geohash5: string;
    quality_bucket: string;
    text_explainer: string;
    indexed_at: string;
    event_raw: EventRaw;
    vector?: Vector;
    alerts: Alert[];
}

interface EventShowProps {
    event: EventIdx;
}

export default function EventShow({ event }: EventShowProps) {
    return (
        <AppLayout>
            <Head title={`Event: ${event.id}`} />

            <div className="mb-8 flex items-center justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-gray-900">Fire Detection Event #{event.id}</h2>
                    <p className="mt-1 text-sm text-gray-600">
                        Detection details and processing information
                    </p>
                </div>
                <Link
                    href="/events"
                    className="rounded-md bg-gray-200 px-4 py-2 text-sm font-semibold text-gray-900 shadow-sm hover:bg-gray-300"
                >
                    Back to List
                </Link>
            </div>

            {/* Event Overview */}
            <div className="bg-white shadow rounded-lg mb-8">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Event Overview</h3>
                    <dl className="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-3">
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Quality Bucket</dt>
                            <dd className="mt-1 text-sm">
                                <span
                                    className={`inline-flex rounded-full px-2 py-1 text-xs font-semibold ${
                                        event.quality_bucket === 'high'
                                            ? 'bg-green-100 text-green-800'
                                            : event.quality_bucket === 'med'
                                            ? 'bg-yellow-100 text-yellow-800'
                                            : 'bg-red-100 text-red-800'
                                    }`}
                                >
                                    {event.quality_bucket}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Geohash</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.geohash5}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Indexed</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {new Date(event.indexed_at).toLocaleString()}
                            </dd>
                        </div>
                        <div className="sm:col-span-3">
                            <dt className="text-sm font-medium text-gray-500">Explainer Text</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.text_explainer}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {/* Raw Detection Data */}
            <div className="bg-white shadow rounded-lg mb-8">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Raw Detection Data</h3>
                    <dl className="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Acquisition Time</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {new Date(event.event_raw.acq_timestamp).toLocaleString()}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Day/Night</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {event.event_raw.daynight === 'D' ? 'Day' : 'Night'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Latitude</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.event_raw.lat.toFixed(6)}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Longitude</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.event_raw.lon.toFixed(6)}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Confidence</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.event_raw.confidence_num}%</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">FRP (Fire Radiative Power)</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.event_raw.frp.toFixed(2)} MW</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Satellite</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.event_raw.satellite}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Instrument</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.event_raw.instrument}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Version</dt>
                            <dd className="mt-1 text-sm text-gray-900">{event.event_raw.version}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Source File</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {event.event_raw.filename} (row {event.event_raw.row_number})
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Ingested</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {new Date(event.event_raw.ingested_at).toLocaleString()}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Source Key</dt>
                            <dd className="mt-1 text-sm font-mono text-gray-900 text-xs">
                                {event.event_raw.source_key}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            {/* Vector Embedding */}
            {event.vector && (
                <div className="bg-white shadow rounded-lg mb-8">
                    <div className="px-4 py-5 sm:p-6">
                        <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Vector Embedding</h3>
                        <dl className="grid grid-cols-1 gap-x-4 gap-y-6">
                            <div>
                                <dt className="text-sm font-medium text-gray-500">Source Text (Embedded)</dt>
                                <dd className="mt-1 text-sm text-gray-900">{event.vector.source_text}</dd>
                            </div>
                            <div>
                                <dt className="text-sm font-medium text-gray-500">Metadata</dt>
                                <dd className="mt-1 text-sm text-gray-900">
                                    <pre className="rounded bg-gray-50 p-2 text-xs">
                                        {JSON.stringify(event.vector.meta_json, null, 2)}
                                    </pre>
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm font-medium text-gray-500">Indexed At</dt>
                                <dd className="mt-1 text-sm text-gray-900">
                                    {new Date(event.vector.indexed_at).toLocaleString()}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            )}

            {/* Generated Alerts */}
            <div className="bg-white shadow rounded-lg">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">
                        Generated Alerts ({event.alerts.length})
                    </h3>
                    {event.alerts.length === 0 ? (
                        <p className="text-sm text-gray-500">No alerts generated for this event yet.</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Severity
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Asset
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Distance
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Created
                                        </th>
                                        <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 bg-white">
                                    {event.alerts.map((alert) => (
                                        <tr key={alert.id}>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm">
                                                <span
                                                    className={`inline-flex rounded-full px-2 text-xs font-semibold leading-5 ${
                                                        alert.severity === 'high'
                                                            ? 'bg-red-100 text-red-800'
                                                            : alert.severity === 'med'
                                                            ? 'bg-yellow-100 text-yellow-800'
                                                            : 'bg-blue-100 text-blue-800'
                                                    }`}
                                                >
                                                    {alert.severity}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                                <Link
                                                    href={`/assets/${alert.asset.id}`}
                                                    className="text-blue-600 hover:text-blue-900"
                                                >
                                                    {alert.asset.name}
                                                </Link>
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                                {alert.distance_km.toFixed(2)} km
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                                {new Date(alert.created_at).toLocaleString()}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-right text-sm font-medium">
                                                <Link
                                                    href={`/alerts/${alert.id}`}
                                                    className="text-blue-600 hover:text-blue-900"
                                                >
                                                    View
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>

            {/* Info Box */}
            <div className="mt-8">
                <InfoBox>
                    <p className="font-medium text-gray-900 mb-1">About This Page</p>
                    <p>
                        This page shows detailed information about a single fire detection event from NASA FIRMS. The Event Overview section displays the quality classification and geohash. The Raw Detection Data section shows the original satellite telemetry including coordinates, confidence level, FRP (Fire Radiative Power in megawatts), satellite/instrument information, and acquisition time. If vector embeddings have been generated for RAG search, they appear in the Vector Embedding section. The Generated Alerts section lists any wildfire alerts that were created for assets within range of this fire detection.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
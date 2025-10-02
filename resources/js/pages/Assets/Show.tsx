import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head, Link } from '@inertiajs/react';

interface Alert {
    id: number;
    severity: string;
    distance_km: number;
    explanation_text: string;
    created_at: string;
}

interface Asset {
    id: number;
    name: string;
    lat: number;
    lon: number;
    radius_km_default: number;
    category: string;
    contact_email: string;
    active: boolean;
    policy_json: any;
    created_at: string;
    alerts: Alert[];
}

interface AssetShowProps {
    asset: Asset;
}

export default function AssetShow({ asset }: AssetShowProps) {
    return (
        <AppLayout>
            <Head title={`Asset: ${asset.name}`} />

            <div className="mb-8 flex items-center justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-gray-900">{asset.name}</h2>
                    <p className="mt-1 text-sm text-gray-600">
                        Asset details and monitoring history
                    </p>
                </div>
                <div className="flex gap-x-3">
                    <Link
                        href={`/assets/${asset.id}/edit`}
                        className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500"
                    >
                        Edit
                    </Link>
                    <Link
                        href="/assets"
                        className="rounded-md bg-gray-200 px-4 py-2 text-sm font-semibold text-gray-900 shadow-sm hover:bg-gray-300"
                    >
                        Back to List
                    </Link>
                </div>
            </div>

            {/* Asset Details Card */}
            <div className="bg-white shadow rounded-lg mb-8">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Asset Details</h3>
                    <dl className="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Name</dt>
                            <dd className="mt-1 text-sm text-gray-900">{asset.name}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Category</dt>
                            <dd className="mt-1 text-sm">
                                <span className="inline-flex rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-800">
                                    {asset.category}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Latitude</dt>
                            <dd className="mt-1 text-sm text-gray-900">{asset.lat.toFixed(6)}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Longitude</dt>
                            <dd className="mt-1 text-sm text-gray-900">{asset.lon.toFixed(6)}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Monitoring Radius</dt>
                            <dd className="mt-1 text-sm text-gray-900">{asset.radius_km_default} km</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Status</dt>
                            <dd className="mt-1 text-sm">
                                <span
                                    className={`inline-flex rounded-full px-2 py-1 text-xs font-semibold ${
                                        asset.active
                                            ? 'bg-green-100 text-green-800'
                                            : 'bg-red-100 text-red-800'
                                    }`}
                                >
                                    {asset.active ? 'Active' : 'Inactive'}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Contact Email</dt>
                            <dd className="mt-1 text-sm text-gray-900">{asset.contact_email}</dd>
                        </div>
                        <div>
                            <dt className="text-sm font-medium text-gray-500">Created</dt>
                            <dd className="mt-1 text-sm text-gray-900">
                                {new Date(asset.created_at).toLocaleString()}
                            </dd>
                        </div>
                        {asset.policy_json && Object.keys(asset.policy_json).length > 0 && (
                            <div className="sm:col-span-2">
                                <dt className="text-sm font-medium text-gray-500">Custom Policy</dt>
                                <dd className="mt-1 text-sm text-gray-900">
                                    <pre className="rounded bg-gray-50 p-2 text-xs">
                                        {JSON.stringify(asset.policy_json, null, 2)}
                                    </pre>
                                </dd>
                            </div>
                        )}
                    </dl>
                </div>
            </div>

            {/* Recent Alerts */}
            <div className="bg-white shadow rounded-lg">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">
                        Recent Alerts ({asset.alerts.length})
                    </h3>
                    {asset.alerts.length === 0 ? (
                        <p className="text-sm text-gray-500">No alerts generated for this asset yet.</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Severity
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
                                    {asset.alerts.map((alert) => (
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
                        This page displays detailed information about a single monitored asset. The Asset Details section shows the location coordinates, monitoring radius, category, status (active/inactive), contact email for alerts, and any custom alert policies. The monitoring radius determines how far from this asset fire detections can be and still trigger an alert. Active assets will receive new alert notifications, while inactive assets will not generate new alerts (but retain their alert history). The Recent Alerts section shows all wildfire alerts that have been generated for this asset, including severity level, distance from the fire to the asset, and creation timestamp.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
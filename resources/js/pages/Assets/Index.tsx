import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head, Link } from '@inertiajs/react';

interface Asset {
    id: number;
    name: string;
    lat: number;
    lon: number;
    radius_km_default: number;
    category: string;
    contact_email: string;
    active: boolean;
    alerts_count: number;
}

interface AssetsIndexProps {
    assets: Asset[];
}

export default function AssetsIndex({ assets }: AssetsIndexProps) {
    return (
        <AppLayout>
            <Head title="Assets" />

            <div className="mb-8 flex items-center justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-gray-900">Assets</h2>
                    <p className="mt-1 text-sm text-gray-600">
                        Manage monitored assets for wildfire alerts
                    </p>
                </div>
                <Link
                    href="/assets/create"
                    className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500"
                >
                    Add Asset
                </Link>
            </div>

            <div className="bg-white shadow rounded-lg overflow-hidden">
                <table className="min-w-full divide-y divide-gray-200">
                    <thead className="bg-gray-50">
                        <tr>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Name
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Category
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Location
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Radius (km)
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Status
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Alerts
                            </th>
                            <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-200 bg-white">
                        {assets.length === 0 ? (
                            <tr>
                                <td colSpan={7} className="px-6 py-4 text-center text-sm text-gray-500">
                                    No assets found. Add your first asset to get started.
                                </td>
                            </tr>
                        ) : (
                            assets.map((asset) => (
                                <tr key={asset.id}>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                        <Link href={`/assets/${asset.id}`} className="text-blue-600 hover:text-blue-900">
                                            {asset.name}
                                        </Link>
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        <span className="inline-flex rounded-full bg-gray-100 px-2 text-xs font-semibold leading-5 text-gray-800">
                                            {asset.category}
                                        </span>
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        {asset.lat.toFixed(4)}, {asset.lon.toFixed(4)}
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        {asset.radius_km_default}
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        <span
                                            className={`inline-flex rounded-full px-2 text-xs font-semibold leading-5 ${
                                                asset.active
                                                    ? 'bg-green-100 text-green-800'
                                                    : 'bg-red-100 text-red-800'
                                            }`}
                                        >
                                            {asset.active ? 'Active' : 'Inactive'}
                                        </span>
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        {asset.alerts_count}
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-right text-sm font-medium">
                                        <Link
                                            href={`/assets/${asset.id}/edit`}
                                            className="text-blue-600 hover:text-blue-900 mr-4"
                                        >
                                            Edit
                                        </Link>
                                        <Link
                                            href={`/assets/${asset.id}`}
                                            method="delete"
                                            as="button"
                                            className="text-red-600 hover:text-red-900"
                                        >
                                            Delete
                                        </Link>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            {/* Info Box */}
            <div className="mt-8">
                <InfoBox>
                    <p className="font-medium text-gray-900 mb-1">About This Page</p>
                    <p>
                        This page lists all monitored assets in the wildfire alert system. Assets represent locations that need fire detection monitoring, such as national parks, power substations, fire department depots, or other critical infrastructure. Each asset has a geographic location (latitude/longitude), a monitoring radius (in kilometers), a category classification, and an active/inactive status. When fire detections occur within an asset's radius, the system automatically generates alerts. The Alerts column shows the total number of alerts generated for each asset. Click Add Asset to create a new monitored location, or click on an asset name to view its details and alert history.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
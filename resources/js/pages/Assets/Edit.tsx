import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head, Link, useForm } from '@inertiajs/react';

interface Asset {
    id: number;
    name: string;
    lat: number;
    lon: number;
    radius_km_default: number;
    category: string;
    contact_email: string;
    active: boolean;
}

interface AssetEditProps {
    asset: Asset;
}

export default function AssetEdit({ asset }: AssetEditProps) {
    const { data, setData, put, processing, errors } = useForm({
        name: asset.name,
        lat: asset.lat.toString(),
        lon: asset.lon.toString(),
        radius_km_default: asset.radius_km_default.toString(),
        category: asset.category,
        contact_email: asset.contact_email,
        active: asset.active,
    });

    function submit(e: React.FormEvent) {
        e.preventDefault();
        put(`/assets/${asset.id}`);
    }

    return (
        <AppLayout>
            <Head title={`Edit Asset: ${asset.name}`} />

            <div className="mb-8">
                <h2 className="text-2xl font-bold text-gray-900">Edit Asset</h2>
                <p className="mt-1 text-sm text-gray-600">
                    Update asset details and monitoring configuration
                </p>
            </div>

            <div className="bg-white shadow rounded-lg">
                <form onSubmit={submit} className="px-4 py-5 sm:p-6">
                    <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div className="col-span-2 sm:col-span-1">
                            <label htmlFor="name" className="block text-sm font-medium text-gray-700">
                                Name
                            </label>
                            <input
                                type="text"
                                id="name"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                className="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            />
                            {errors.name && <p className="mt-2 text-sm text-red-600">{errors.name}</p>}
                        </div>

                        <div className="col-span-2 sm:col-span-1">
                            <label htmlFor="category" className="block text-sm font-medium text-gray-700">
                                Category
                            </label>
                            <select
                                id="category"
                                value={data.category}
                                onChange={(e) => setData('category', e.target.value)}
                                className="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            >
                                <option value="park">Park</option>
                                <option value="substation">Substation</option>
                                <option value="depot">Depot</option>
                                <option value="other">Other</option>
                            </select>
                            {errors.category && <p className="mt-2 text-sm text-red-600">{errors.category}</p>}
                        </div>

                        <div className="col-span-2 sm:col-span-1">
                            <label htmlFor="lat" className="block text-sm font-medium text-gray-700">
                                Latitude
                            </label>
                            <input
                                type="number"
                                step="0.0001"
                                id="lat"
                                value={data.lat}
                                onChange={(e) => setData('lat', e.target.value)}
                                className="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            />
                            {errors.lat && <p className="mt-2 text-sm text-red-600">{errors.lat}</p>}
                        </div>

                        <div className="col-span-2 sm:col-span-1">
                            <label htmlFor="lon" className="block text-sm font-medium text-gray-700">
                                Longitude
                            </label>
                            <input
                                type="number"
                                step="0.0001"
                                id="lon"
                                value={data.lon}
                                onChange={(e) => setData('lon', e.target.value)}
                                className="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            />
                            {errors.lon && <p className="mt-2 text-sm text-red-600">{errors.lon}</p>}
                        </div>

                        <div className="col-span-2 sm:col-span-1">
                            <label htmlFor="radius_km_default" className="block text-sm font-medium text-gray-700">
                                Radius (km)
                            </label>
                            <input
                                type="number"
                                step="1"
                                id="radius_km_default"
                                value={data.radius_km_default}
                                onChange={(e) => setData('radius_km_default', e.target.value)}
                                className="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            />
                            {errors.radius_km_default && <p className="mt-2 text-sm text-red-600">{errors.radius_km_default}</p>}
                        </div>

                        <div className="col-span-2 sm:col-span-1">
                            <label htmlFor="contact_email" className="block text-sm font-medium text-gray-700">
                                Contact Email
                            </label>
                            <input
                                type="email"
                                id="contact_email"
                                value={data.contact_email}
                                onChange={(e) => setData('contact_email', e.target.value)}
                                className="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            />
                            {errors.contact_email && <p className="mt-2 text-sm text-red-600">{errors.contact_email}</p>}
                        </div>

                        <div className="col-span-2">
                            <div className="flex items-center">
                                <input
                                    type="checkbox"
                                    id="active"
                                    checked={data.active}
                                    onChange={(e) => setData('active', e.target.checked)}
                                    className="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                />
                                <label htmlFor="active" className="ml-2 block text-sm text-gray-900">
                                    Active
                                </label>
                            </div>
                        </div>
                    </div>

                    <div className="mt-6 flex items-center justify-end gap-x-6">
                        <Link
                            href={`/assets/${asset.id}`}
                            className="text-sm font-semibold leading-6 text-gray-900"
                        >
                            Cancel
                        </Link>
                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-md bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                        >
                            Update Asset
                        </button>
                    </div>
                </form>
            </div>

            {/* Info Box */}
            <div className="mt-8">
                <InfoBox>
                    <p className="font-medium text-gray-900 mb-1">About This Page</p>
                    <p>
                        Use this form to update an existing monitored asset. You can change the asset name, location coordinates, category, monitoring radius, contact email, or active status. Changing the monitoring radius affects future alert generation - a larger radius provides earlier warning of distant fires but may increase alert volume. Deactivating an asset (unchecking Active) will prevent new alerts from being generated, but preserves the asset record and alert history. Changes to contact email will apply to future alert notifications. Geographic location changes may affect which fire detections trigger alerts for this asset.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
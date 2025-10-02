import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head } from '@inertiajs/react';

interface EventsIndexProps {
    events: {
        data: any[];
    };
    filters: any;
}

export default function EventsIndex({ events, filters }: EventsIndexProps) {
    return (
        <AppLayout>
            <Head title="Events" />

            <div className="mb-8">
                <h2 className="text-2xl font-bold text-gray-900">Fire Detection Events</h2>
                <p className="mt-1 text-sm text-gray-600">
                    Indexed events from NASA FIRMS data
                </p>
            </div>

            <div className="bg-white shadow rounded-lg overflow-hidden">
                <table className="min-w-full divide-y divide-gray-200">
                    <thead className="bg-gray-50">
                        <tr>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                ID
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Quality
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Geohash
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Indexed At
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-200 bg-white">
                        {events.data.length === 0 ? (
                            <tr>
                                <td colSpan={4} className="px-6 py-4 text-center text-sm text-gray-500">
                                    No events found. Run data:pull and data:normalize to import events.
                                </td>
                            </tr>
                        ) : (
                            events.data.map((event) => (
                                <tr key={event.id}>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                        {event.id}
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        <span
                                            className={`inline-flex rounded-full px-2 text-xs font-semibold leading-5 ${
                                                event.quality_bucket === 'high'
                                                    ? 'bg-green-100 text-green-800'
                                                    : event.quality_bucket === 'med'
                                                    ? 'bg-yellow-100 text-yellow-800'
                                                    : 'bg-red-100 text-red-800'
                                            }`}
                                        >
                                            {event.quality_bucket}
                                        </span>
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        {event.geohash5}
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        {new Date(event.indexed_at).toLocaleString()}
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
                        This page displays indexed fire detection events from NASA FIRMS (Fire Information for Resource Management System). Each event represents a normalized wildfire detection with quality classifications (high/med/low) based on confidence level and fire radiative power (FRP). Events are geolocated with a 5-character geohash for spatial indexing. Use the Run Demo button on the Dashboard to load sample events, or run <code className="bg-gray-100 px-1 rounded">php artisan data:pull</code> and <code className="bg-gray-100 px-1 rounded">php artisan data:normalize</code> to import real NASA FIRMS data.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
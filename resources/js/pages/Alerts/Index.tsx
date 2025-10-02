import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head } from '@inertiajs/react';

interface AlertsIndexProps {
    alerts: {
        data: any[];
    };
    filters: any;
}

export default function AlertsIndex({ alerts, filters }: AlertsIndexProps) {
    return (
        <AppLayout>
            <Head title="Alerts" />

            <div className="mb-8">
                <h2 className="text-2xl font-bold text-gray-900">Wildfire Alerts</h2>
                <p className="mt-1 text-sm text-gray-600">
                    Generated alerts for monitored assets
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
                                Severity
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Asset
                            </th>
                            <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Created At
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-200 bg-white">
                        {alerts.data.length === 0 ? (
                            <tr>
                                <td colSpan={4} className="px-6 py-4 text-center text-sm text-gray-500">
                                    No alerts generated yet. Run alerts:run to generate alerts.
                                </td>
                            </tr>
                        ) : (
                            alerts.data.map((alert) => (
                                <tr key={alert.id}>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                        {alert.id}
                                    </td>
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
                                        {alert.asset?.name || 'N/A'}
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                        {new Date(alert.created_at).toLocaleString()}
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
                        This page lists all generated wildfire alerts for monitored assets. Alerts are automatically created when fire detections occur within the configured radius of an asset. Each alert has a severity classification (high/med/low) based on multiple factors including distance from the asset, fire radiative power (FRP), confidence level, and asset category. Alerts include template-based narratives with RAG context from similar historical fire events, groundedness validation with citations, and tracking of email delivery status. Run <code className="bg-gray-100 px-1 rounded">php artisan alerts:run</code> or use the Demo button to generate alerts.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
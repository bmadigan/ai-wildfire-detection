import AppLayout from '@/Layouts/AppLayout';
import InfoBox from '@/Components/InfoBox';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

interface DashboardProps {
    stats: {
        total_events_raw: number;
        total_events_indexed: number;
        total_vectors: number;
        total_assets: number;
        total_alerts: number;
        alerts_high: number;
        alerts_med: number;
        alerts_low: number;
    };
    recentRuns: any[];
    recentAlerts: any[];
    activeAssets: number;
}

export default function Dashboard({ stats, recentRuns, recentAlerts, activeAssets }: DashboardProps) {
    const [isRunningDemo, setIsRunningDemo] = useState(false);

    const handleRunDemo = () => {
        if (!confirm('This will clear all existing data and load demo data. Continue?')) {
            return;
        }

        setIsRunningDemo(true);

        router.post('/demo/run', {}, {
            onSuccess: () => {
                setIsRunningDemo(false);
            },
            onError: () => {
                setIsRunningDemo(false);
                alert('Failed to run demo. Please check the logs.');
            },
        });
    };

    return (
        <AppLayout>
            <Head title="Dashboard" />

            <div className="mb-8 flex items-start justify-between">
                <div>
                    <h2 className="text-2xl font-bold text-gray-900">Dashboard</h2>
                    <p className="mt-1 text-sm text-gray-600">
                        Overview of wildfire detection system
                    </p>
                </div>
                <button
                    type="button"
                    onClick={handleRunDemo}
                    disabled={isRunningDemo}
                    className="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    {isRunningDemo ? 'Running Demo...' : 'Run Demo'}
                </button>
            </div>

            {/* Stats Grid */}
            <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mb-8">
                <div className="overflow-hidden rounded-lg bg-white px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-gray-500">Raw Events</dt>
                    <dd className="mt-1 text-3xl font-semibold tracking-tight text-gray-900">
                        {stats.total_events_raw.toLocaleString()}
                    </dd>
                </div>
                <div className="overflow-hidden rounded-lg bg-white px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-gray-500">Indexed Events</dt>
                    <dd className="mt-1 text-3xl font-semibold tracking-tight text-gray-900">
                        {stats.total_events_indexed.toLocaleString()}
                    </dd>
                </div>
                <div className="overflow-hidden rounded-lg bg-white px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-gray-500">Vectors</dt>
                    <dd className="mt-1 text-3xl font-semibold tracking-tight text-gray-900">
                        {stats.total_vectors.toLocaleString()}
                    </dd>
                </div>
                <div className="overflow-hidden rounded-lg bg-white px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-gray-500">Active Assets</dt>
                    <dd className="mt-1 text-3xl font-semibold tracking-tight text-gray-900">
                        {activeAssets}
                    </dd>
                </div>
            </div>

            {/* Alerts Stats */}
            <div className="grid grid-cols-1 gap-5 sm:grid-cols-3 mb-8">
                <div className="overflow-hidden rounded-lg bg-red-50 px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-red-900">High Severity Alerts</dt>
                    <dd className="mt-1 text-3xl font-semibold tracking-tight text-red-900">
                        {stats.alerts_high}
                    </dd>
                </div>
                <div className="overflow-hidden rounded-lg bg-yellow-50 px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-yellow-900">Medium Severity Alerts</dt>
                    <dd className="mt-1 text-3xl font-semibold tracking-tight text-yellow-900">
                        {stats.alerts_med}
                    </dd>
                </div>
                <div className="overflow-hidden rounded-lg bg-blue-50 px-4 py-5 shadow">
                    <dt className="truncate text-sm font-medium text-blue-900">Low Severity Alerts</dt>
                    <dd className="mt-1 text-3xl font-semibold tracking-tight text-blue-900">
                        {stats.alerts_low}
                    </dd>
                </div>
            </div>

            {/* Recent Runs */}
            <div className="bg-white shadow rounded-lg mb-8">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Recent Runs</h3>
                    {recentRuns.length === 0 ? (
                        <p className="text-sm text-gray-500">No runs yet. Import some data to get started.</p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Command
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Status
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Rows Processed
                                        </th>
                                        <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            Started
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 bg-white">
                                    {recentRuns.map((run) => (
                                        <tr key={run.id}>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                                {run.command}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                                <span
                                                    className={`inline-flex rounded-full px-2 text-xs font-semibold leading-5 ${
                                                        run.status === 'completed'
                                                            ? 'bg-green-100 text-green-800'
                                                            : run.status === 'failed'
                                                            ? 'bg-red-100 text-red-800'
                                                            : 'bg-yellow-100 text-yellow-800'
                                                    }`}
                                                >
                                                    {run.status}
                                                </span>
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                                {run.rows_processed?.toLocaleString() || 0}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                                {new Date(run.started_at).toLocaleString()}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>

            {/* Recent Alerts */}
            <div className="bg-white shadow rounded-lg">
                <div className="px-4 py-5 sm:p-6">
                    <h3 className="text-lg font-medium leading-6 text-gray-900 mb-4">Recent Alerts</h3>
                    {recentAlerts.length === 0 ? (
                        <p className="text-sm text-gray-500">No alerts generated yet.</p>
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
                                            Created
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 bg-white">
                                    {recentAlerts.map((alert) => (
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
                                                {alert.asset?.name || 'N/A'}
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                                {new Date(alert.created_at).toLocaleString()}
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
                        The Dashboard provides a real-time overview of the wildfire detection system. It displays key metrics including the number of raw NASA FIRMS events ingested, normalized events, vector embeddings generated, and active assets being monitored. The alert statistics show the breakdown of generated alerts by severity level (high/medium/low). Recent runs show the history of data processing commands, while recent alerts display the latest wildfire notifications sent to monitored assets.
                    </p>
                </InfoBox>
            </div>
        </AppLayout>
    );
}
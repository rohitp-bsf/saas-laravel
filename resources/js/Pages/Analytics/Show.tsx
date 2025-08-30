import React, { useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Repository, Review, Finding, PageProps } from '@/types';

interface AnalyticsProps extends PageProps {
    repository: Repository;
    analytics: {
        overview: {
            total_reviews: number;
            total_findings: number;
            avg_findings_per_review: number;
            pass_rate: number;
            most_active_period: string;
        };
        trend_data: Array<{
            date: string;
            reviews: number;
            findings: number;
            pass_rate: number;
        }>;
        rule_violations: Array<{
            rule_code: string;
            rule_name: string;
            category: string;
            count: number;
            severity: string;
            trend: 'up' | 'down' | 'stable';
        }>;
        file_hotspots: Array<{
            file_path: string;
            findings_count: number;
            review_frequency: number;
            average_issues_per_review: number;
        }>;
        severity_breakdown: {
            error: number;
            warning: number;
            info: number;
        };
        category_breakdown: Record<string, number>;
        time_analysis: {
            avg_review_duration: number;
            fastest_review: number;
            slowest_review: number;
            peak_hours: Array<{ hour: number; count: number }>;
        };
    };
}

export default function Analytics({ repository, analytics }: AnalyticsProps) {
    const [timeRange, setTimeRange] = useState<string>('30d');
    const [activeTab, setActiveTab] = useState<string>('overview');

    const formatDuration = (seconds: number) => {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes}m ${remainingSeconds}s`;
    };

    const formatPercentage = (value: number) => {
        return `${(value * 100).toFixed(1)}%`;
    };

    const getTrendIcon = (trend: string) => {
        switch (trend) {
            case 'up':
                return '📈';
            case 'down':
                return '📉';
            case 'stable':
                return '➡️';
            default:
                return '📊';
        }
    };

    const getSeverityColor = (severity: string) => {
        switch (severity) {
            case 'error':
                return 'text-red-600';
            case 'warning':
                return 'text-yellow-600';
            case 'info':
                return 'text-blue-600';
            default:
                return 'text-gray-600';
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Analytics - {repository.full_name}
                        </h2>
                        <p className="text-sm text-gray-600 mt-1">
                            Code review insights and trends
                        </p>
                    </div>
                    <div className="flex space-x-2">
                        <select
                            value={timeRange}
                            onChange={(e) => setTimeRange(e.target.value)}
                            className="border-gray-300 rounded-md shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                        >
                            <option value="7d">Last 7 days</option>
                            <option value="30d">Last 30 days</option>
                            <option value="90d">Last 90 days</option>
                            <option value="1y">Last year</option>
                        </select>
                        <Link
                            href={`/repositories/${repository.id}/reviews`}
                            className="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                        >
                            ← Back to Reviews
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title={`Analytics - ${repository.full_name}`} />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {/* Tab Navigation */}
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-200">
                            <nav className="-mb-px flex space-x-8 px-6">
                                {[
                                    { id: 'overview', name: 'Overview', icon: '📊' },
                                    { id: 'trends', name: 'Trends', icon: '📈' },
                                    { id: 'violations', name: 'Rule Violations', icon: '⚠️' },
                                    { id: 'hotspots', name: 'File Hotspots', icon: '🔥' },
                                    { id: 'performance', name: 'Performance', icon: '⚡' },
                                ].map((tab) => (
                                    <button
                                        key={tab.id}
                                        onClick={() => setActiveTab(tab.id)}
                                        className={`py-4 px-1 border-b-2 font-medium text-sm flex items-center space-x-2 ${
                                            activeTab === tab.id
                                                ? 'border-indigo-500 text-indigo-600'
                                                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                                        }`}
                                    >
                                        <span>{tab.icon}</span>
                                        <span>{tab.name}</span>
                                    </button>
                                ))}
                            </nav>
                        </div>

                        <div className="p-6">
                            {/* Overview Tab */}
                            {activeTab === 'overview' && (
                                <div className="space-y-6">
                                    {/* Key Metrics */}
                                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <div className="text-3xl font-bold text-gray-900">{analytics.overview.total_reviews}</div>
                                            <div className="text-sm text-gray-600">Total Reviews</div>
                                        </div>
                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <div className="text-3xl font-bold text-gray-900">{analytics.overview.total_findings}</div>
                                            <div className="text-sm text-gray-600">Total Findings</div>
                                        </div>
                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <div className="text-3xl font-bold text-gray-900">{analytics.overview.avg_findings_per_review.toFixed(1)}</div>
                                            <div className="text-sm text-gray-600">Avg Findings/Review</div>
                                        </div>
                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <div className="text-3xl font-bold text-green-600">{formatPercentage(analytics.overview.pass_rate)}</div>
                                            <div className="text-sm text-gray-600">Pass Rate</div>
                                        </div>
                                    </div>

                                    {/* Severity Breakdown */}
                                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <h3 className="text-lg font-medium text-gray-900 mb-4">Findings by Severity</h3>
                                            <div className="space-y-3">
                                                <div className="flex justify-between items-center">
                                                    <span className="flex items-center space-x-2">
                                                        <span className="w-3 h-3 bg-red-500 rounded-full"></span>
                                                        <span>Errors</span>
                                                    </span>
                                                    <span className="font-medium text-red-600">{analytics.severity_breakdown.error}</span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="flex items-center space-x-2">
                                                        <span className="w-3 h-3 bg-yellow-500 rounded-full"></span>
                                                        <span>Warnings</span>
                                                    </span>
                                                    <span className="font-medium text-yellow-600">{analytics.severity_breakdown.warning}</span>
                                                </div>
                                                <div className="flex justify-between items-center">
                                                    <span className="flex items-center space-x-2">
                                                        <span className="w-3 h-3 bg-blue-500 rounded-full"></span>
                                                        <span>Info</span>
                                                    </span>
                                                    <span className="font-medium text-blue-600">{analytics.severity_breakdown.info}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <h3 className="text-lg font-medium text-gray-900 mb-4">Findings by Category</h3>
                                            <div className="space-y-3">
                                                {Object.entries(analytics.category_breakdown).map(([category, count]) => (
                                                    <div key={category} className="flex justify-between items-center">
                                                        <span className="capitalize">{category.replace('_', ' ')}</span>
                                                        <span className="font-medium">{count}</span>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {/* Rule Violations Tab */}
                            {activeTab === 'violations' && (
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900 mb-6">Most Common Rule Violations</h3>
                                    <div className="space-y-4">
                                        {analytics.rule_violations.map((violation, index) => (
                                            <div key={violation.rule_code} className="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                                <div className="flex-1">
                                                    <div className="flex items-center space-x-3">
                                                        <span className="text-2xl font-bold text-gray-400">#{index + 1}</span>
                                                        <div>
                                                            <div className="font-medium text-gray-900">{violation.rule_name}</div>
                                                            <div className="text-sm text-gray-600">
                                                                {violation.rule_code} • {violation.category}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div className="flex items-center space-x-4">
                                                    <div className="text-right">
                                                        <div className="text-lg font-bold text-gray-900">{violation.count}</div>
                                                        <div className={`text-sm ${getSeverityColor(violation.severity)}`}>
                                                            {violation.severity}
                                                        </div>
                                                    </div>
                                                    <div className="text-2xl">{getTrendIcon(violation.trend)}</div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* File Hotspots Tab */}
                            {activeTab === 'hotspots' && (
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900 mb-6">Files with Most Issues</h3>
                                    <div className="space-y-4">
                                        {analytics.file_hotspots.map((file, index) => (
                                            <div key={file.file_path} className="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                                <div className="flex-1">
                                                    <div className="flex items-center space-x-3">
                                                        <span className="text-2xl">🔥</span>
                                                        <div>
                                                            <div className="font-medium text-gray-900 font-mono text-sm">
                                                                {file.file_path}
                                                            </div>
                                                            <div className="text-sm text-gray-600">
                                                                {file.average_issues_per_review.toFixed(1)} avg issues per review
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div className="text-right">
                                                    <div className="text-lg font-bold text-red-600">{file.findings_count}</div>
                                                    <div className="text-sm text-gray-500">total findings</div>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* Performance Tab */}
                            {activeTab === 'performance' && (
                                <div className="space-y-6">
                                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <div className="text-3xl font-bold text-gray-900">
                                                {formatDuration(analytics.time_analysis.avg_review_duration)}
                                            </div>
                                            <div className="text-sm text-gray-600">Avg Review Duration</div>
                                        </div>
                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <div className="text-3xl font-bold text-green-600">
                                                {formatDuration(analytics.time_analysis.fastest_review)}
                                            </div>
                                            <div className="text-sm text-gray-600">Fastest Review</div>
                                        </div>
                                        <div className="bg-gray-50 rounded-lg p-6">
                                            <div className="text-3xl font-bold text-red-600">
                                                {formatDuration(analytics.time_analysis.slowest_review)}
                                            </div>
                                            <div className="text-sm text-gray-600">Slowest Review</div>
                                        </div>
                                    </div>

                                    <div className="bg-gray-50 rounded-lg p-6">
                                        <h3 className="text-lg font-medium text-gray-900 mb-4">Peak Activity Hours</h3>
                                        <div className="grid grid-cols-6 md:grid-cols-12 gap-2">
                                            {analytics.time_analysis.peak_hours.map((hour) => (
                                                <div key={hour.hour} className="text-center">
                                                    <div className={`h-8 bg-indigo-${Math.min(hour.count * 100, 500)} rounded mb-1`}></div>
                                                    <div className="text-xs text-gray-600">{hour.hour}:00</div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            )}

                            {/* Trends Tab */}
                            {activeTab === 'trends' && (
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900 mb-6">Review Trends Over Time</h3>
                                    <div className="bg-gray-50 rounded-lg p-6">
                                        <div className="text-center text-gray-500">
                                            📈 Trend visualization would be implemented here with a charting library like Chart.js or Recharts
                                        </div>
                                        <div className="mt-4 space-y-2">
                                            {analytics.trend_data.slice(-7).map((data, index) => (
                                                <div key={data.date} className="flex justify-between items-center py-2 border-b border-gray-200">
                                                    <span className="text-sm text-gray-600">{data.date}</span>
                                                    <div className="flex space-x-4 text-sm">
                                                        <span>Reviews: {data.reviews}</span>
                                                        <span>Findings: {data.findings}</span>
                                                        <span className="text-green-600">Pass Rate: {formatPercentage(data.pass_rate)}</span>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
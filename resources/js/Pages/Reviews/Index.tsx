import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Repository, Review, PageProps } from '@/types';

interface ReviewsIndexProps extends PageProps {
    repository: Repository;
    reviews: {
        data: Review[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    statistics: {
        total_reviews: number;
        avg_findings_per_review: number;
        most_common_violations: Array<{
            rule_code: string;
            rule_name: string;
            count: number;
        }>;
        trend_data: Array<{
            date: string;
            reviews: number;
            findings: number;
        }>;
    };
}

export default function Index({ repository, reviews, statistics }: ReviewsIndexProps) {
    const [selectedStatus, setSelectedStatus] = useState<string>('all');

    const getStatusColor = (status: string) => {
        switch (status) {
            case 'completed':
                return 'bg-green-100 text-green-800';
            case 'failed':
                return 'bg-red-100 text-red-800';
            case 'in_progress':
                return 'bg-yellow-100 text-yellow-800';
            case 'pending':
                return 'bg-gray-100 text-gray-800';
            default:
                return 'bg-gray-100 text-gray-800';
        }
    };

    const getResultColor = (result: string) => {
        switch (result) {
            case 'passed':
                return 'text-green-600';
            case 'failed':
                return 'text-red-600';
            case 'warning':
                return 'text-yellow-600';
            default:
                return 'text-gray-600';
        }
    };

    const formatDuration = (seconds: number | null) => {
        if (!seconds) return 'N/A';
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes}m ${remainingSeconds}s`;
    };

    const retryReview = (reviewId: number) => {
        router.post(`/repositories/${repository.id}/reviews/${reviewId}/retry`, {}, {
            onSuccess: () => {
                // Refresh the page to show updated status
                router.reload();
            },
            onError: (errors) => {
                console.error('Failed to retry review:', errors);
            }
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Reviews for {repository.full_name}
                        </h2>
                        <p className="text-sm text-gray-600 mt-1">
                            {repository.provider} • {reviews.total} total reviews
                        </p>
                    </div>
                    <Link
                        href={`/repositories/${repository.id}`}
                        className="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                    >
                        ← Back to Repository
                    </Link>
                </div>
            }
        >
            <Head title={`Reviews - ${repository.full_name}`} />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {/* Statistics Cards */}
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <div className="text-3xl font-bold text-gray-900">
                                {statistics.total_reviews}
                            </div>
                            <div className="text-sm text-gray-600">Total Reviews</div>
                        </div>
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <div className="text-3xl font-bold text-gray-900">
                                {statistics.avg_findings_per_review.toFixed(1)}
                            </div>
                            <div className="text-sm text-gray-600">Avg Findings per Review</div>
                        </div>
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <div className="text-3xl font-bold text-gray-900">
                                {statistics.most_common_violations.length > 0 
                                    ? statistics.most_common_violations[0].count 
                                    : 0}
                            </div>
                            <div className="text-sm text-gray-600">
                                Most Common Issue
                                {statistics.most_common_violations.length > 0 && (
                                    <div className="text-xs text-gray-500 mt-1">
                                        {statistics.most_common_violations[0].rule_code}
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Filters */}
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <div className="flex items-center space-x-4">
                                <label className="text-sm font-medium text-gray-700">Filter by Status:</label>
                                <select
                                    value={selectedStatus}
                                    onChange={(e) => setSelectedStatus(e.target.value)}
                                    className="border-gray-300 rounded-md shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                >
                                    <option value="all">All</option>
                                    <option value="completed">Completed</option>
                                    <option value="failed">Failed</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="pending">Pending</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {/* Reviews List */}
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <h3 className="text-lg font-medium text-gray-900 mb-4">Recent Reviews</h3>
                            
                            {reviews.data.length === 0 ? (
                                <div className="text-center py-8">
                                    <div className="text-gray-500">No reviews found for this repository.</div>
                                    <div className="text-sm text-gray-400 mt-2">
                                        Reviews will appear here when pull requests are created.
                                    </div>
                                </div>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="min-w-full divide-y divide-gray-200">
                                        <thead className="bg-gray-50">
                                            <tr>
                                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    PR / Commit
                                                </th>
                                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Status
                                                </th>
                                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Result
                                                </th>
                                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Findings
                                                </th>
                                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Duration
                                                </th>
                                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Created
                                                </th>
                                                <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Actions
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="bg-white divide-y divide-gray-200">
                                            {reviews.data
                                                .filter(review => selectedStatus === 'all' || review.status === selectedStatus)
                                                .map((review) => (
                                                <tr key={review.id} className="hover:bg-gray-50">
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        <div>
                                                            <div className="text-sm font-medium text-gray-900">
                                                                PR #{review.pull_request_number}
                                                            </div>
                                                            <div className="text-sm text-gray-500 font-mono">
                                                                {review.commit_sha?.substring(0, 7)}
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getStatusColor(review.status)}`}>
                                                            {review.status.replace('_', ' ')}
                                                        </span>
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap">
                                                        {review.overall_result && (
                                                            <span className={`text-sm font-medium ${getResultColor(review.overall_result)}`}>
                                                                {review.overall_result}
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                        {review.findings?.length || 0}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        {formatDuration(review.duration)}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        {new Date(review.created_at).toLocaleDateString()}
                                                    </td>
                                                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                                        <Link
                                                            href={`/repositories/${repository.id}/reviews/${review.id}`}
                                                            className="text-indigo-600 hover:text-indigo-900"
                                                        >
                                                            View
                                                        </Link>
                                                        {review.status === 'failed' && (
                                                            <button
                                                                onClick={() => retryReview(review.id)}
                                                                className="text-yellow-600 hover:text-yellow-900"
                                                            >
                                                                Retry
                                                            </button>
                                                        )}
                                                        {review.status === 'completed' && (
                                                            <a
                                                                href={`/repositories/${repository.id}/reviews/${review.id}/download/json`}
                                                                className="text-green-600 hover:text-green-900"
                                                                download
                                                            >
                                                                Download
                                                            </a>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}

                            {/* Pagination */}
                            {reviews.last_page > 1 && (
                                <div className="mt-6 flex items-center justify-between">
                                    <div className="text-sm text-gray-700">
                                        Showing {((reviews.current_page - 1) * reviews.per_page) + 1} to{' '}
                                        {Math.min(reviews.current_page * reviews.per_page, reviews.total)} of{' '}
                                        {reviews.total} results
                                    </div>
                                    <div className="flex space-x-2">
                                        {reviews.current_page > 1 && (
                                            <Link
                                                href={`/repositories/${repository.id}/reviews?page=${reviews.current_page - 1}`}
                                                className="px-3 py-2 text-sm bg-white border border-gray-300 rounded-md hover:bg-gray-50"
                                            >
                                                Previous
                                            </Link>
                                        )}
                                        {reviews.current_page < reviews.last_page && (
                                            <Link
                                                href={`/repositories/${repository.id}/reviews?page=${reviews.current_page + 1}`}
                                                className="px-3 py-2 text-sm bg-white border border-gray-300 rounded-md hover:bg-gray-50"
                                            >
                                                Next
                                            </Link>
                                        )}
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
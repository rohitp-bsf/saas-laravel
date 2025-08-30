import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { PageProps, Repository, Review } from '@/types';
import { useState } from 'react';

interface DashboardProps extends PageProps {
    repositories: Repository[];
    recentReviews: Review[];
    stats: {
        totalRepositories: number;
        totalReviews: number;
        passedReviews: number;
        failedReviews: number;
        avgFindingsPerReview: number;
    };
    connectedProviders: string[];
}

export default function Dashboard() {
    const { repositories = [], recentReviews = [], stats, connectedProviders = [] } = usePage<DashboardProps>().props;
    const [isDisconnecting, setIsDisconnecting] = useState(false);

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

    const getResultIcon = (result: string) => {
        switch (result) {
            case 'passed':
                return '✅';
            case 'failed':
                return '❌';
            case 'warning':
                return '⚠️';
            default:
                return '🔄';
        }
    };

    const handleDisconnect = (provider: string) => {
        if (confirm(`Are you sure you want to disconnect your ${provider} account? This will remove access to your repositories.`)) {
            setIsDisconnecting(true);
            router.delete(route('oauth.disconnect', provider), {
                onSuccess: () => {
                    setIsDisconnecting(false);
                },
                onError: () => {
                    setIsDisconnecting(false);
                }
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Dashboard
                </h2>
            }
        >
            <Head title="Dashboard" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                    {/* Statistics Cards */}
                    {stats && (
                        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
                            <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                                <div className="text-3xl font-bold text-gray-900">{stats.totalRepositories}</div>
                                <div className="text-sm text-gray-600">Repositories</div>
                            </div>
                            <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                                <div className="text-3xl font-bold text-gray-900">{stats.totalReviews}</div>
                                <div className="text-sm text-gray-600">Total Reviews</div>
                            </div>
                            <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                                <div className="text-3xl font-bold text-green-600">{stats.passedReviews}</div>
                                <div className="text-sm text-gray-600">Passed</div>
                            </div>
                            <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                                <div className="text-3xl font-bold text-red-600">{stats.failedReviews}</div>
                                <div className="text-sm text-gray-600">Failed</div>
                            </div>
                            <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                                <div className="text-3xl font-bold text-gray-900">{stats.avgFindingsPerReview?.toFixed(1) || '0.0'}</div>
                                <div className="text-sm text-gray-600">Avg Issues</div>
                            </div>
                        </div>
                    )}

                    {/* Connected Providers Section */}
                    {connectedProviders && connectedProviders.length > 0 && (
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6">
                                <h3 className="text-lg font-medium text-gray-900 mb-4">Connected Accounts</h3>
                                <div className="flex flex-wrap gap-4">
                                    {connectedProviders.map((provider) => (
                                        <div key={provider} className="flex items-center justify-between bg-gray-50 rounded-lg px-4 py-2 w-full sm:w-auto">
                                            <div className="flex items-center">
                                                <span className="capitalize font-medium">{provider}</span>
                                            </div>
                                            <button
                                                onClick={() => handleDisconnect(provider)}
                                                disabled={isDisconnecting}
                                                className="text-sm text-red-600 hover:text-red-800 disabled:opacity-50"
                                            >
                                                {isDisconnecting ? 'Disconnecting...' : 'Disconnect'}
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>
                    )}

                    {/* Quick Actions */}
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <h3 className="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                            <div className="flex flex-wrap gap-4">
                                <Link
                                    href="/repositories"
                                    className="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                >
                                    📚 Manage Repositories
                                </Link>
                                <Link
                                    href="/repositories/create"
                                    className="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:bg-green-700 active:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                >
                                    ➕ Add Repository
                                </Link>
                                {!connectedProviders.includes('github') && (
                                    <button
                                        onClick={(e) => {
                                            e.preventDefault();
                                            e.stopPropagation();
                                            window.location.href = '/auth/github';
                                        }}
                                        className="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                    >
                                        🔗 Connect GitHub
                                    </button>
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        {/* Recent Repositories */}
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6">
                                <div className="flex justify-between items-center mb-4">
                                    <h3 className="text-lg font-medium text-gray-900">Recent Repositories</h3>
                                    <Link 
                                        href="/repositories" 
                                        className="text-sm text-indigo-600 hover:text-indigo-900"
                                    >
                                        View all →
                                    </Link>
                                </div>
                                
                                {repositories.length === 0 ? (
                                    <div className="text-center py-8">
                                        <div className="text-gray-500 mb-2">No repositories connected yet.</div>
                                        <Link
                                            href="/repositories/create"
                                            className="text-indigo-600 hover:text-indigo-900 text-sm"
                                        >
                                            Add your first repository →
                                        </Link>
                                    </div>
                                ) : (
                                    <div className="space-y-3">
                                        {repositories.slice(0, 5).map((repository) => (
                                            <div key={repository.id} className="flex items-center justify-between p-3 border border-gray-200 rounded-lg hover:bg-gray-50">
                                                <div>
                                                    <div className="font-medium text-gray-900">{repository.full_name}</div>
                                                    <div className="text-sm text-gray-500 flex items-center space-x-2">
                                                        <span className="capitalize">{repository.provider}</span>
                                                        <span>•</span>
                                                        <span className={repository.is_active ? 'text-green-600' : 'text-gray-400'}>
                                                            {repository.is_active ? 'Active' : 'Inactive'}
                                                        </span>
                                                    </div>
                                                </div>
                                                <div className="flex space-x-2">
                                                    <Link
                                                        href={`/repositories/${repository.id}/reviews`}
                                                        className="text-indigo-600 hover:text-indigo-900 text-sm"
                                                    >
                                                        Reviews
                                                    </Link>
                                                    <Link
                                                        href={`/repositories/${repository.id}`}
                                                        className="text-gray-600 hover:text-gray-900 text-sm"
                                                    >
                                                        Settings
                                                    </Link>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* Recent Reviews */}
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div className="p-6">
                                <h3 className="text-lg font-medium text-gray-900 mb-4">Recent Reviews</h3>
                                
                                {recentReviews.length === 0 ? (
                                    <div className="text-center py-8">
                                        <div className="text-gray-500 mb-2">No reviews yet.</div>
                                        <div className="text-sm text-gray-400">
                                            Reviews will appear here when pull requests are created.
                                        </div>
                                    </div>
                                ) : (
                                    <div className="space-y-3">
                                        {recentReviews.slice(0, 5).map((review) => (
                                            <div key={review.id} className="flex items-center justify-between p-3 border border-gray-200 rounded-lg hover:bg-gray-50">
                                                <div>
                                                    <div className="flex items-center space-x-2">
                                                        <span className="font-medium text-gray-900">
                                                            PR #{review.pull_request_number}
                                                        </span>
                                                        <span className={`inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${getStatusColor(review.status)}`}>
                                                            {review.status.replace('_', ' ')}
                                                        </span>
                                                    </div>
                                                    <div className="text-sm text-gray-500">
                                                        {review.repository?.full_name} • {review.commit_sha?.substring(0, 7)}
                                                    </div>
                                                </div>
                                                <div className="flex items-center space-x-2">
                                                    {review.overall_result && (
                                                        <span className="text-lg">{getResultIcon(review.overall_result)}</span>
                                                    )}
                                                    <Link
                                                        href={`/repositories/${review.repository_id}/reviews/${review.id}`}
                                                        className="text-indigo-600 hover:text-indigo-900 text-sm"
                                                    >
                                                        View
                                                    </Link>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Welcome Message for New Users */}
                    {repositories.length === 0 && (
                        <div className="bg-indigo-50 border border-indigo-200 rounded-lg p-6">
                            <div className="text-center">
                                <h3 className="text-lg font-medium text-indigo-900 mb-2">
                                    🎉 Welcome to IntelliReview!
                                </h3>
                                <p className="text-indigo-700 mb-4">
                                    Get started by connecting your Git provider and adding your first repository.
                                </p>
                                <div className="flex justify-center space-x-4">
                                    {!connectedProviders.includes('github') && (
                                        <button
                                            onClick={(e) => {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                window.location.href = '/auth/github';
                                            }}
                                            className="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                        >
                                            Connect GitHub
                                        </button>
                                    )}
                                    {!connectedProviders.includes('gitlab') && (
                                        <button
                                            onClick={(e) => {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                window.location.href = '/auth/gitlab';
                                            }}
                                            className="inline-flex items-center px-4 py-2 bg-orange-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-orange-700 focus:bg-orange-700 active:bg-orange-900 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                        >
                                            Connect GitLab
                                        </button>
                                    )}
                                    {!connectedProviders.includes('bitbucket') && (
                                        <button
                                            onClick={(e) => {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                window.location.href = '/auth/bitbucket';
                                            }}
                                            className="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                        >
                                            Connect Bitbucket
                                        </button>
                                    )}
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
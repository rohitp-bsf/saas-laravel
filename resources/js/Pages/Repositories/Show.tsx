import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { PageProps } from '@/types';

interface Review {
    id: number;
    pull_request_number: number;
    commit_sha: string;
    status: string;
    overall_result: string | null;
    summary: {
        total_files: number;
        files_analyzed: number;
        total_findings: number;
        error_count: number;
        warning_count: number;
        info_count: number;
    } | null;
    created_at: string;
    completed_at: string | null;
}

interface Repository {
    id: number;
    provider: string;
    full_name: string;
    repository_url: string;
    default_branch: string;
    is_active: boolean;
    created_at: string;
    reviews: Review[];
    configuration?: {
        id: number;
        rules_config: Record<string, any>;
        thresholds: Record<string, any>;
    };
}

interface Props extends PageProps {
    repository: Repository;
}

export default function Show({ repository }: Props) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        {repository.full_name}
                    </h2>
                    <div className="space-x-2">
                        <Link
                            href={`/repositories/${repository.id}/reviews`}
                            className="bg-indigo-500 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded"
                        >
                            View Reviews
                        </Link>
                        <Link
                            href={`/repositories/${repository.id}/analytics`}
                            className="bg-purple-500 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded"
                        >
                            Analytics
                        </Link>
                        <Link
                            href={`/repositories/${repository.id}/configuration`}
                            className="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
                        >
                            Configure
                        </Link>
                        <Link
                            href={route('repositories.index')}
                            className="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded"
                        >
                            Back to Repositories
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title={`Repository - ${repository.full_name}`} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                    {/* Repository Info */}
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <h3 className="text-lg font-medium text-gray-900 mb-4">Repository Information</h3>
                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">Provider</label>
                                    <span className={`mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                        repository.provider === 'github' ? 'bg-gray-100 text-gray-800' :
                                        repository.provider === 'gitlab' ? 'bg-orange-100 text-orange-800' :
                                        'bg-blue-100 text-blue-800'
                                    }`}>
                                        {repository.provider}
                                    </span>
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">Status</label>
                                    <span className={`mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                        repository.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                    }`}>
                                        {repository.is_active ? 'Active' : 'Inactive'}
                                    </span>
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">Default Branch</label>
                                    <p className="mt-1 text-sm text-gray-900">{repository.default_branch}</p>
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700">Connected Since</label>
                                    <p className="mt-1 text-sm text-gray-900">
                                        {new Date(repository.created_at).toLocaleDateString()}
                                    </p>
                                </div>
                                <div className="sm:col-span-2">
                                    <label className="block text-sm font-medium text-gray-700">Repository URL</label>
                                    <a
                                        href={repository.repository_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="mt-1 text-sm text-blue-600 hover:text-blue-800"
                                    >
                                        {repository.repository_url}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Recent Reviews */}
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <div className="flex justify-between items-center mb-4">
                                <h3 className="text-lg font-medium text-gray-900">Recent Code Reviews</h3>
                                <Link
                                    href={`/repositories/${repository.id}/reviews`}
                                    className="text-sm text-indigo-600 hover:text-indigo-900"
                                >
                                    View All Reviews →
                                </Link>
                            </div>
                            {repository.reviews.length === 0 ? (
                                <p className="text-gray-600">No code reviews yet. Reviews will appear here when pull requests are created.</p>
                            ) : (
                                <div className="space-y-4">
                                    {repository.reviews.map((review) => (
                                        <div
                                            key={review.id}
                                            className="border border-gray-200 rounded-lg p-4"
                                        >
                                            <div className="flex items-center justify-between mb-2">
                                                <h4 className="font-medium text-gray-900">
                                                    Pull Request #{review.pull_request_number}
                                                </h4>
                                                <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                                    review.status === 'completed' ? 'bg-green-100 text-green-800' :
                                                    review.status === 'failed' ? 'bg-red-100 text-red-800' :
                                                    review.status === 'in_progress' ? 'bg-yellow-100 text-yellow-800' :
                                                    'bg-gray-100 text-gray-800'
                                                }`}>
                                                    {review.status}
                                                </span>
                                            </div>
                                            <p className="text-sm text-gray-600 mb-2">
                                                Commit: {review.commit_sha.substring(0, 8)}
                                            </p>
                                            {review.summary && (
                                                <div className="grid grid-cols-2 gap-4 sm:grid-cols-4 text-sm">
                                                    <div>
                                                        <span className="font-medium">Files:</span> {review.summary.files_analyzed}
                                                    </div>
                                                    <div>
                                                        <span className="font-medium text-red-600">Errors:</span> {review.summary.error_count}
                                                    </div>
                                                    <div>
                                                        <span className="font-medium text-yellow-600">Warnings:</span> {review.summary.warning_count}
                                                    </div>
                                                    <div>
                                                        <span className="font-medium text-blue-600">Info:</span> {review.summary.info_count}
                                                    </div>
                                                </div>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Configuration Summary */}
                    {repository.configuration && (
                        <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div className="p-6">
                                <div className="flex justify-between items-center mb-4">
                                    <h3 className="text-lg font-medium text-gray-900">Configuration</h3>
                                    <Link
                                        href={route('repositories.edit', repository.id)}
                                        className="text-sm text-blue-600 hover:text-blue-800"
                                    >
                                        Edit Configuration
                                    </Link>
                                </div>
                                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Active Rules</label>
                                        <p className="mt-1 text-sm text-gray-900">
                                            {Object.values(repository.configuration.rules_config).filter((config: any) => config.enabled).length} rules enabled
                                        </p>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Error Threshold</label>
                                        <p className="mt-1 text-sm text-gray-900">
                                            Max {repository.configuration.thresholds.max_errors || 0} errors allowed
                                        </p>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Warning Threshold</label>
                                        <p className="mt-1 text-sm text-gray-900">
                                            Max {repository.configuration.thresholds.max_warnings || 5} warnings allowed
                                        </p>
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700">Block on Failure</label>
                                        <p className="mt-1 text-sm text-gray-900">
                                            {repository.configuration.thresholds.block_on_failure ? 'Yes' : 'No'}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
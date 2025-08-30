import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { PageProps } from '@/types';

interface Props extends PageProps {
    connectedProviders: string[];
}

export default function Dashboard({ auth, connectedProviders }: Props) {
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
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="p-6 text-gray-900">
                            <h3 className="text-lg font-medium text-gray-900 mb-4">Welcome, {auth.user.name}!</h3>
                            
                            <div className="mb-6">
                                <h4 className="text-md font-medium text-gray-800 mb-2">Connected Git Providers</h4>
                                {connectedProviders.length > 0 ? (
                                    <div className="flex flex-wrap gap-2">
                                        {connectedProviders.map((provider) => (
                                            <span 
                                                key={provider} 
                                                className="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800 capitalize"
                                            >
                                                {provider}
                                            </span>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="text-gray-600">No Git providers connected yet.</p>
                                )}
                            </div>
                            
                            <div className="flex flex-wrap gap-4">
                                <Link
                                    href={route('repositories.index')}
                                    className="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                >
                                    📦 Manage Repositories
                                </Link>
                                
                                {connectedProviders.length > 0 && (
                                    <Link
                                        href={route('repositories.auto-connect')}
                                        className="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:bg-green-700 active:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                    >
                                        🔄 Auto-Connect Repositories
                                    </Link>
                                )}
                                
                                <Link
                                    href={route('profile.edit')}
                                    className="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                >
                                    ⚙️ Profile Settings
                                </Link>
                            </div>
                            
                            <div className="mt-8">
                                <h4 className="text-md font-medium text-gray-800 mb-2">Quick Actions</h4>
                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div className="border rounded-lg p-4">
                                        <h5 className="font-medium text-gray-900">Connect Git Provider</h5>
                                        <p className="text-sm text-gray-600 mt-1">Connect your GitHub, GitLab, or Bitbucket account to start analyzing repositories.</p>
                                        <div className="mt-3 space-y-2">
                                            {!connectedProviders.includes('github') && (
                                                <button
                                                    onClick={(e) => {
                                                        e.preventDefault();
                                                        e.stopPropagation();
                                                        window.location.href = '/auth/github';
                                                    }}
                                                    className="inline-flex items-center px-3 py-1 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                                >
                                                    🔗 Connect GitHub
                                                </button>
                                            )}
                                            {!connectedProviders.includes('gitlab') && (
                                                <button
                                                    onClick={(e) => {
                                                        e.preventDefault();
                                                        e.stopPropagation();
                                                        window.location.href = '/auth/gitlab';
                                                    }}
                                                    className="inline-flex items-center px-3 py-1 bg-orange-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-orange-700 focus:bg-orange-700 active:bg-orange-900 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                                >
                                                    🔗 Connect GitLab
                                                </button>
                                            )}
                                            {!connectedProviders.includes('bitbucket') && (
                                                <button
                                                    onClick={(e) => {
                                                        e.preventDefault();
                                                        e.stopPropagation();
                                                        window.location.href = '/auth/bitbucket';
                                                    }}
                                                    className="inline-flex items-center px-3 py-1 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                                >
                                                    🔗 Connect Bitbucket
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                    
                                    <div className="border rounded-lg p-4">
                                        <h5 className="font-medium text-gray-900">Add Repository</h5>
                                        <p className="text-sm text-gray-600 mt-1">Manually connect a repository or refresh your connected repositories.</p>
                                        <div className="mt-3">
                                            <Link
                                                href={route('repositories.create')}
                                                className="inline-flex items-center px-3 py-1 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                            >
                                                ➕ Add Repository
                                            </Link>
                                        </div>
                                    </div>
                                    
                                    <div className="border rounded-lg p-4">
                                        <h5 className="font-medium text-gray-900">View Analytics</h5>
                                        <p className="text-sm text-gray-600 mt-1">View code quality metrics and insights across your repositories.</p>
                                        <div className="mt-3">
                                            <Link
                                                href={route('repositories.index')}
                                                className="inline-flex items-center px-3 py-1 bg-purple-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-purple-700 focus:bg-purple-700 active:bg-purple-900 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                            >
                                                📊 View Analytics
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

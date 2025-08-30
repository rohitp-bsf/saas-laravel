import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import { useState, useMemo } from 'react';

interface Repository {
    id: number;
    provider: string;
    full_name: string;
    repository_url: string;
    default_branch: string;
    is_active: boolean;
    created_at: string;
    configuration?: {
        id: number;
        rules_config: Record<string, any>;
        thresholds: Record<string, any>;
    };
}

interface Props extends PageProps {
    repositories: Repository[];
    connectedProviders: string[];
}

export default function Index({ repositories, connectedProviders }: Props) {
    const { auth } = usePage<PageProps>().props;
    const [searchTerm, setSearchTerm] = useState('');
    const [isDisconnecting, setIsDisconnecting] = useState<string | null>(null);
    
    // Filter repositories based on search term
    const filteredRepositories = useMemo(() => {
        if (!searchTerm) {
            return repositories;
        }
        
        return repositories.filter(repo => 
            repo.full_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
            repo.provider.toLowerCase().includes(searchTerm.toLowerCase())
        );
    }, [repositories, searchTerm]);

    const handleToggleStatus = (repository: Repository) => {
        router.patch(route('repositories.toggle', repository.id), {}, {
            preserveScroll: true,
        });
    };

    const handleDelete = (repository: Repository) => {
        if (confirm('Are you sure you want to disconnect this repository?')) {
            router.delete(route('repositories.destroy', repository.id));
        }
    };

    // Function to handle OAuth redirects properly
    const handleOAuthRedirect = (provider: string, e: React.MouseEvent<HTMLButtonElement>) => {
        // Prevent any default behavior that might cause AJAX requests
        e.preventDefault();
        e.stopPropagation();
        
        // Ensure this is a full browser redirect, not an AJAX request
        window.location.href = route('oauth.redirect', provider);
    };

    const handleDisconnectProvider = (provider: string) => {
        if (confirm(`Are you sure you want to disconnect your ${provider} account? This will remove access to all your ${provider} repositories.`)) {
            setIsDisconnecting(provider);
            router.delete(route('oauth.disconnect', provider), {
                onSuccess: () => {
                    setIsDisconnecting(null);
                },
                onError: () => {
                    setIsDisconnecting(null);
                }
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Repositories
                    </h2>
                    <Link
                        href={route('repositories.create')}
                        className="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
                    >
                        Connect Repository
                    </Link>
                </div>
            }
        >
            <Head title="Repositories" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="p-6 text-gray-900">
                            {/* Connected Providers Section */}
                            {connectedProviders.length > 0 && (
                                <div className="mb-6">
                                    <h3 className="text-lg font-medium text-gray-900 mb-3">Connected Accounts</h3>
                                    <div className="flex flex-wrap gap-3">
                                        {connectedProviders.map((provider) => (
                                            <div key={provider} className="flex items-center justify-between bg-gray-50 rounded-lg px-4 py-2 w-full sm:w-auto">
                                                <div className="flex items-center">
                                                    <span className="capitalize font-medium">{provider}</span>
                                                </div>
                                                <button
                                                    onClick={() => handleDisconnectProvider(provider)}
                                                    disabled={isDisconnecting === provider}
                                                    className="text-sm text-red-600 hover:text-red-800 disabled:opacity-50 ml-4"
                                                >
                                                    {isDisconnecting === provider ? 'Disconnecting...' : 'Disconnect'}
                                                </button>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {connectedProviders.length === 0 && (
                                <div className="text-center py-8">
                                    <h3 className="text-lg font-medium text-gray-900 mb-2">
                                        No Git providers connected
                                    </h3>
                                    <p className="text-gray-600 mb-4">
                                        Connect your GitHub, GitLab, or Bitbucket account to get started.
                                    </p>
                                    <div className="space-x-2">
                                        <button
                                            onClick={(e) => handleOAuthRedirect('github', e)}
                                            className="bg-gray-800 hover:bg-gray-900 text-white font-bold py-2 px-4 rounded"
                                        >
                                            Connect GitHub
                                        </button>
                                        <button
                                            onClick={(e) => handleOAuthRedirect('gitlab', e)}
                                            className="bg-orange-500 hover:bg-orange-600 text-white font-bold py-2 px-4 rounded"
                                        >
                                            Connect GitLab
                                        </button>
                                        <button
                                            onClick={(e) => handleOAuthRedirect('bitbucket', e)}
                                            className="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
                                        >
                                            Connect Bitbucket
                                        </button>
                                    </div>
                                </div>
                            )}

                            {connectedProviders.length > 0 && (
                                <>
                                    <div className="mb-6">
                                        <div className="relative rounded-md shadow-sm w-full max-w-md">
                                            <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <svg className="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fillRule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clipRule="evenodd" />
                                                </svg>
                                            </div>
                                            <input
                                                type="text"
                                                className="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 pr-12 py-2 sm:text-sm border-gray-300 rounded-md"
                                                placeholder="Search repositories..."
                                                value={searchTerm}
                                                onChange={(e) => setSearchTerm(e.target.value)}
                                            />
                                            {searchTerm && (
                                                <div className="absolute inset-y-0 right-0 pr-3 flex items-center">
                                                    <button
                                                        onClick={() => setSearchTerm('')}
                                                        className="text-gray-400 hover:text-gray-500 focus:outline-none"
                                                    >
                                                        <svg className="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                            <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clipRule="evenodd" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    {filteredRepositories.length === 0 && (
                                        <div className="text-center py-8">
                                            <h3 className="text-lg font-medium text-gray-900 mb-2">
                                                {searchTerm ? 'No repositories match your search' : 'No repositories connected'}
                                            </h3>
                                            <p className="text-gray-600 mb-4">
                                                {searchTerm 
                                                    ? `No repositories match your search term "${searchTerm}". Try a different search term.` 
                                                    : 'Connect your first repository to start automated code reviews.'}
                                            </p>
                                            {!searchTerm && (
                                                <Link
                                                    href={route('repositories.create')}
                                                    className="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
                                                >
                                                    Connect Repository
                                                </Link>
                                            )}
                                        </div>
                                    )}

                                    {filteredRepositories.length > 0 && (
                                        <div className="space-y-4">
                                            <div className="text-sm text-gray-500 mb-2">
                                                Showing {filteredRepositories.length} of {repositories.length} repositories
                                                {searchTerm && (
                                                    <span className="ml-2">
                                                        (filtered by "{searchTerm}")
                                                    </span>
                                                )}
                                            </div>
                                            {filteredRepositories.map((repository) => (
                                                <div
                                                    key={repository.id}
                                                    className="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
                                                >
                                                    <div className="flex items-center justify-between">
                                                        <div className="flex items-center space-x-3">
                                                            <div className="flex-shrink-0">
                                                                <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                                                    repository.provider === 'github' ? 'bg-gray-100 text-gray-800' :
                                                                    repository.provider === 'gitlab' ? 'bg-orange-100 text-orange-800' :
                                                                    'bg-blue-100 text-blue-800'
                                                                }`}>
                                                                    {repository.provider}
                                                                </span>
                                                            </div>
                                                            <div>
                                                                <h3 className="text-lg font-medium text-gray-900">
                                                                    <Link
                                                                        href={route('repositories.show', repository.id)}
                                                                        className="hover:text-blue-600"
                                                                    >
                                                                        {repository.full_name}
                                                                    </Link>
                                                                </h3>
                                                                <p className="text-sm text-gray-500">
                                                                    Default branch: {repository.default_branch}
                                                                </p>
                                                            </div>
                                                        </div>
                                                        <div className="flex items-center space-x-2">
                                                            <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                                                repository.is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                                            }`}>
                                                                {repository.is_active ? 'Active' : 'Inactive'}
                                                            </span>
                                                            <button
                                                                onClick={() => handleToggleStatus(repository)}
                                                                className="text-sm text-blue-600 hover:text-blue-800"
                                                            >
                                                                {repository.is_active ? 'Deactivate' : 'Activate'}
                                                            </button>
                                                            <Link
                                                                href={route('repositories.edit', repository.id)}
                                                                className="text-sm text-blue-600 hover:text-blue-800"
                                                            >
                                                                Configure
                                                            </Link>
                                                            <button
                                                                onClick={() => handleDelete(repository)}
                                                                className="text-sm text-red-600 hover:text-red-800"
                                                            >
                                                                Disconnect
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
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

    const handleAutoConnect = () => {
        if (confirm('This will automatically connect all repositories from your connected Git providers. Do you want to continue?')) {
            router.post(route('repositories.auto-connect'));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Repositories
                    </h2>
                    <div className="flex space-x-2">
                        <Link
                            href={route('repositories.create')}
                            className="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded"
                        >
                            Connect Repository
                        </Link>
                    </div>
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
                                    <div className="flex justify-between items-center mb-3">
                                        <h3 className="text-lg font-medium text-gray-900">Connected Accounts</h3>
                                        <button
                                            onClick={handleAutoConnect}
                                            className="bg-green-600 hover:bg-green-700 text-white text-sm font-bold py-1 px-3 rounded"
                                        >
                                            Auto-Connect Repositories
                                        </button>
                                    </div>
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
                                            className="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded"
                                        >
                                            Connect Bitbucket
                                        </button>
                                    </div>
                                </div>
                            )}

                            {/* Repositories List */}
                            {connectedProviders.length > 0 && (
                                <div>
                                    <div className="mb-4 flex justify-between items-center">
                                        <h3 className="text-lg font-medium text-gray-900">
                                            Connected Repositories ({filteredRepositories.length})
                                        </h3>
                                        <div className="flex space-x-2">
                                            <input
                                                type="text"
                                                placeholder="Search repositories..."
                                                value={searchTerm}
                                                onChange={(e) => setSearchTerm(e.target.value)}
                                                className="border border-gray-300 rounded-md px-3 py-1 text-sm"
                                            />
                                        </div>
                                    </div>

                                    {filteredRepositories.length === 0 ? (
                                        <div className="text-center py-8">
                                            <h3 className="text-lg font-medium text-gray-900 mb-2">
                                                No repositories connected
                                            </h3>
                                            <p className="text-gray-600 mb-4">
                                                {searchTerm 
                                                    ? 'No repositories match your search.' 
                                                    : 'Connect repositories from your Git providers to get started.'}
                                            </p>
                                            <Link
                                                href={route('repositories.create')}
                                                className="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded"
                                            >
                                                Connect Repository
                                            </Link>
                                        </div>
                                    ) : (
                                        <div className="overflow-x-auto">
                                            <table className="min-w-full divide-y divide-gray-200">
                                                <thead className="bg-gray-50">
                                                    <tr>
                                                        <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                            Repository
                                                        </th>
                                                        <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                            Provider
                                                        </th>
                                                        <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                            Status
                                                        </th>
                                                        <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                            Actions
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody className="bg-white divide-y divide-gray-200">
                                                    {filteredRepositories.map((repository) => (
                                                        <tr key={repository.id}>
                                                            <td className="px-6 py-4 whitespace-nowrap">
                                                                <div className="text-sm font-medium text-gray-900">
                                                                    {repository.full_name}
                                                                </div>
                                                                <div className="text-sm text-gray-500">
                                                                    {repository.default_branch}
                                                                </div>
                                                            </td>
                                                            <td className="px-6 py-4 whitespace-nowrap">
                                                                <span className="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 capitalize">
                                                                    {repository.provider}
                                                                </span>
                                                            </td>
                                                            <td className="px-6 py-4 whitespace-nowrap">
                                                                {repository.is_active ? (
                                                                    <span className="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                                        Active
                                                                    </span>
                                                                ) : (
                                                                    <span className="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                                        Inactive
                                                                    </span>
                                                                )}
                                                            </td>
                                                            <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                                <Link 
                                                                    href={route('repositories.show', repository.id)} 
                                                                    className="text-indigo-600 hover:text-indigo-900 mr-3"
                                                                >
                                                                    View
                                                                </Link>
                                                                <Link 
                                                                    href={route('repositories.configuration', repository.id)} 
                                                                    className="text-indigo-600 hover:text-indigo-900 mr-3"
                                                                >
                                                                    Configure
                                                                </Link>
                                                                <button
                                                                    onClick={() => {
                                                                        if (confirm('Are you sure you want to disconnect this repository?')) {
                                                                            router.delete(route('repositories.destroy', repository.id));
                                                                        }
                                                                    }}
                                                                    className="text-red-600 hover:text-red-900"
                                                                >
                                                                    Disconnect
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
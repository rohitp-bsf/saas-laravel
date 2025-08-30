import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler, useEffect, useState, useMemo } from 'react';
import { PageProps } from '@/types';

interface AvailableRepository {
    id: string;
    name: string;
    full_name: string;
    url: string;
    default_branch: string;
    private: boolean;
    provider: string;
    organization?: string;
    owner_type?: string;
}

interface GroupedRepositories {
    [key: string]: {
        name: string;
        repositories: AvailableRepository[];
    };
}

interface Props extends PageProps {
    availableRepositories: AvailableRepository[];
    groupedRepositories: GroupedRepositories;
    connectedProviders: string[];
}

export default function Create({ availableRepositories, groupedRepositories, connectedProviders }: Props) {
    const { auth } = usePage<PageProps>().props;
    const { data, setData, post, processing, errors } = useForm({
        provider: '',
        repository_url: '',
        full_name: '',
        default_branch: '',
    });
    
    const [isRefreshing, setIsRefreshing] = useState(false);
    const [searchTerm, setSearchTerm] = useState('');
    const [isDisconnecting, setIsDisconnecting] = useState<string | null>(null);

    // Debug: Log the data received from the backend
    useEffect(() => {
        console.log('Available Repositories:', availableRepositories);
        console.log('Grouped Repositories:', groupedRepositories);
        console.log('Connected Providers:', connectedProviders);
        
        // Log repository count per organization
        Object.entries(groupedRepositories).forEach(([orgName, orgData]) => {
            console.log(`Organization ${orgName} has ${orgData.repositories.length} repositories`);
        });
        
        // Log total repository count
        const totalRepoCount = Object.values(groupedRepositories).reduce((total, org) => total + org.repositories.length, 0);
        console.log(`Total repositories: ${totalRepoCount}`);
        
        // Additional debugging - check for duplicates
        const repoUrls = availableRepositories.map(repo => repo.url);
        const uniqueRepoUrls = [...new Set(repoUrls)];
        if (repoUrls.length !== uniqueRepoUrls.length) {
            console.warn('Potential duplicate repositories found:', repoUrls.length - uniqueRepoUrls.length);
        }
    }, [availableRepositories, groupedRepositories, connectedProviders]);

    // Filter repositories based on search term
    const filteredGroupedRepositories = useMemo(() => {
        if (!searchTerm) {
            return groupedRepositories;
        }
        
        const filtered: GroupedRepositories = {};
        
        Object.entries(groupedRepositories).forEach(([orgName, orgData]) => {
            // Filter repositories within each organization
            const filteredRepos = orgData.repositories.filter(repo => 
                repo.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
                repo.full_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
                (repo.organization && repo.organization.toLowerCase().includes(searchTerm.toLowerCase()))
            );
            
            // Only include organizations that have matching repositories
            if (filteredRepos.length > 0) {
                filtered[orgName] = {
                    name: orgData.name,
                    repositories: filteredRepos
                };
            }
        });
        
        return filtered;
    }, [groupedRepositories, searchTerm]);

    const handleRepositorySelect = (repository: AvailableRepository) => {
        setData({
            provider: repository.provider,
            repository_url: repository.url,
            full_name: repository.full_name,
            default_branch: repository.default_branch,
        });
    };
    
    const handleRefresh = () => {
        setIsRefreshing(true);
        // Reload the page to fetch fresh repository data
        window.location.reload();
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

    const handleAutoConnect = () => {
        if (confirm('This will automatically connect all repositories from your connected Git providers. Do you want to continue?')) {
            router.post(route('repositories.auto-connect'));
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('repositories.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Connect Repository
                    </h2>
                    <Link
                        href={route('repositories.index')}
                        className="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded"
                    >
                        Back to Repositories
                    </Link>
                </div>
            }
        >
            <Head title="Connect Repository" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="p-6 text-gray-900">
                            {/* Connected Providers Section */}
                            {connectedProviders.length > 0 && (
                                <div className="mb-6">
                                    <div className="flex justify-between items-center mb-3">
                                        <h3 className="text-lg font-medium text-gray-900">Connected Accounts</h3>
                                        <div className="flex space-x-2">
                                            <button
                                                onClick={handleRefresh}
                                                disabled={isRefreshing}
                                                className="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-1 px-3 rounded disabled:opacity-50"
                                            >
                                                {isRefreshing ? 'Refreshing...' : 'Refresh Repositories'}
                                            </button>
                                            <button
                                                onClick={handleAutoConnect}
                                                className="bg-green-600 hover:bg-green-700 text-white text-sm font-bold py-1 px-3 rounded"
                                            >
                                                Auto-Connect All
                                            </button>
                                        </div>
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
                                    <div className="mt-2 text-sm text-gray-600">
                                        <p>💡 Tip: Use "Auto-Connect All" to automatically connect all repositories from your connected Git providers.</p>
                                    </div>
                                </div>
                            )}

                            {connectedProviders.length === 0 && (
                                <div className="text-center py-8">
                                    <h3 className="text-lg font-medium text-gray-900 mb-2">
                                        No Git providers connected
                                    </h3>
                                    <p className="text-gray-600 mb-4">
                                        Connect your GitHub, GitLab, or Bitbucket account first.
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

                            {/* Repository Selection */}
                            {connectedProviders.length > 0 && (
                                <div>
                                    <div className="mb-4 flex justify-between items-center">
                                        <h3 className="text-lg font-medium text-gray-900">
                                            Available Repositories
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

                                    {availableRepositories.length === 0 ? (
                                        <div className="text-center py-8">
                                            <h3 className="text-lg font-medium text-gray-900 mb-2">
                                                No repositories found
                                            </h3>
                                            <p className="text-gray-600 mb-4">
                                                We couldn't find any repositories from your connected accounts.
                                                Try refreshing or connecting a different account.
                                            </p>
                                            <button
                                                onClick={handleRefresh}
                                                disabled={isRefreshing}
                                                className="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50 mr-2"
                                            >
                                                {isRefreshing ? 'Refreshing...' : 'Refresh Repositories'}
                                            </button>
                                            <button
                                                onClick={handleAutoConnect}
                                                className="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded"
                                            >
                                                Auto-Connect All
                                            </button>
                                        </div>
                                    ) : (
                                        <div>
                                            <div className="mb-4">
                                                <p className="text-sm text-gray-600">
                                                    Found {availableRepositories.length} repositories across {Object.keys(groupedRepositories).length} organizations.
                                                </p>
                                            </div>
                                            
                                            {/* Grouped Repository List */}
                                            <div className="space-y-6">
                                                {Object.entries(filteredGroupedRepositories).map(([orgName, orgData]) => (
                                                    <div key={orgName} className="border rounded-lg">
                                                        <div className="bg-gray-50 px-4 py-2 border-b">
                                                            <h4 className="font-medium text-gray-900">
                                                                {orgData.name} ({orgData.repositories.length} repositories)
                                                            </h4>
                                                        </div>
                                                        <div className="p-4">
                                                            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                                                {orgData.repositories.map((repository) => (
                                                                    <div 
                                                                        key={repository.id}
                                                                        onClick={() => handleRepositorySelect(repository)}
                                                                        className={`border rounded-lg p-4 cursor-pointer hover:bg-gray-50 ${
                                                                            data.repository_url === repository.url ? 'ring-2 ring-indigo-500 bg-indigo-50' : ''
                                                                        }`}
                                                                    >
                                                                        <div className="flex justify-between items-start">
                                                                            <div>
                                                                                <h5 className="font-medium text-gray-900">{repository.name}</h5>
                                                                                <p className="text-sm text-gray-600">{repository.full_name}</p>
                                                                            </div>
                                                                            <span className="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 capitalize">
                                                                                {repository.provider}
                                                                            </span>
                                                                        </div>
                                                                        <div className="mt-2 flex items-center text-sm text-gray-500">
                                                                            <span className={`inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${
                                                                                repository.private 
                                                                                    ? 'bg-yellow-100 text-yellow-800' 
                                                                                    : 'bg-green-100 text-green-800'
                                                                            }`}>
                                                                                {repository.private ? 'Private' : 'Public'}
                                                                            </span>
                                                                            {repository.organization && (
                                                                                <span className="ml-2 inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                                                    {repository.organization}
                                                                                </span>
                                                                            )}
                                                                        </div>
                                                                    </div>
                                                                ))}
                                                            </div>
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            )}

                            {/* Repository Connection Form */}
                            {data.repository_url && (
                                <div className="mt-8 pt-6 border-t">
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Connect Selected Repository</h3>
                                    <form onSubmit={submit}>
                                        <input type="hidden" name="provider" value={data.provider} />
                                        <input type="hidden" name="repository_url" value={data.repository_url} />
                                        <input type="hidden" name="full_name" value={data.full_name} />
                                        <input type="hidden" name="default_branch" value={data.default_branch} />
                                        
                                        <div className="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                                            <h4 className="font-medium text-blue-800 mb-2">Repository to Connect</h4>
                                            <div className="flex justify-between items-center">
                                                <div>
                                                    <p className="font-medium">{data.full_name}</p>
                                                    <p className="text-sm text-blue-700">{data.repository_url}</p>
                                                </div>
                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 capitalize">
                                                    {data.provider}
                                                </span>
                                            </div>
                                        </div>
                                        
                                        {errors.provider && <div className="text-red-500 text-sm mb-2">{errors.provider}</div>}
                                        {errors.repository_url && <div className="text-red-500 text-sm mb-2">{errors.repository_url}</div>}
                                        {errors.full_name && <div className="text-red-500 text-sm mb-2">{errors.full_name}</div>}
                                        {errors.default_branch && <div className="text-red-500 text-sm mb-2">{errors.default_branch}</div>}
                                        
                                        <div className="flex items-center justify-end">
                                            <button
                                                type="submit"
                                                disabled={processing}
                                                className="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50"
                                            >
                                                Connect Repository
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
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
                                            className="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
                                        >
                                            Connect Bitbucket
                                        </button>
                                    </div>
                                </div>
                            )}

                            {connectedProviders.length > 0 && (
                                <>
                                    <div className="mb-8">
                                        <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-4">
                                            <h3 className="text-lg font-medium text-gray-900">
                                                Available Repositories
                                            </h3>
                                            <div className="flex gap-2 w-full sm:w-auto">
                                                <div className="relative rounded-md shadow-sm flex-grow sm:flex-grow-0">
                                                    <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                        <svg className="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                            <path fillRule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clipRule="evenodd" />
                                                        </svg>
                                                    </div>
                                                    <input
                                                        type="text"
                                                        className="focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:w-64 pl-10 pr-12 py-2 sm:text-sm border-gray-300 rounded-md"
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
                                                <button
                                                    onClick={handleRefresh}
                                                    disabled={isRefreshing}
                                                    className="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                                                >
                                                    {isRefreshing ? (
                                                        <>
                                                            <svg className="animate-spin -ml-1 mr-2 h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"></circle>
                                                                <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                            </svg>
                                                            Refreshing...
                                                        </>
                                                    ) : (
                                                        <>
                                                            <svg className="-ml-1 mr-1 h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                            </svg>
                                                            Refresh
                                                        </>
                                                    )}
                                                </button>
                                            </div>
                                        </div>
                                        {Object.keys(filteredGroupedRepositories).length === 0 ? (
                                            <div className="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                                                <div className="flex">
                                                    <div className="flex-shrink-0">
                                                        <svg className="h-5 w-5 text-yellow-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                            <path fillRule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clipRule="evenodd" />
                                                        </svg>
                                                    </div>
                                                    <div className="ml-3">
                                                        <p className="text-sm text-yellow-700">
                                                            {searchTerm ? (
                                                                <>
                                                                    No repositories match your search term "{searchTerm}". 
                                                                    <br />
                                                                    <button 
                                                                        onClick={() => setSearchTerm('')}
                                                                        className="font-medium underline"
                                                                    >
                                                                        Clear search
                                                                    </button> to see all repositories.
                                                                </>
                                                            ) : (
                                                                <>
                                                                    No repositories available. Make sure your connected accounts have access to repositories.
                                                                    <br />
                                                                    <span className="font-medium">Debug info:</span> Found {availableRepositories.length} total repositories across {Object.keys(groupedRepositories).length} organizations.
                                                                </>
                                                            )}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        ) : (
                                            <div className="space-y-6">
                                                <div className="text-sm text-gray-500 mb-2">
                                                    Showing {Object.values(filteredGroupedRepositories).reduce((total, org) => total + org.repositories.length, 0)} of {availableRepositories.length} repositories from {Object.keys(filteredGroupedRepositories).length} organizations
                                                    {searchTerm && (
                                                        <span className="ml-2">
                                                            (filtered by "{searchTerm}")
                                                        </span>
                                                    )}
                                                </div>
                                                {Object.entries(filteredGroupedRepositories).map(([orgName, orgData]) => (
                                                    <div key={orgName} className="border border-gray-200 rounded-lg">
                                                        <div className="bg-gray-50 px-4 py-3 border-b border-gray-200 rounded-t-lg">
                                                            <h4 className="font-medium text-gray-900">
                                                                {orgName} ({orgData.repositories.length} {orgData.repositories.length === 1 ? 'repository' : 'repositories'})
                                                            </h4>
                                                        </div>
                                                        <div className="p-4 space-y-2 max-h-96 overflow-y-auto">
                                                            {orgData.repositories.map((repository) => (
                                                                <div
                                                                    key={`${repository.provider}-${repository.id}`}
                                                                    className={`border rounded-lg p-3 cursor-pointer transition-colors ${
                                                                        data.repository_url === repository.url
                                                                            ? 'border-blue-500 bg-blue-50'
                                                                            : 'border-gray-200 hover:border-gray-300'
                                                                    }`}
                                                                    onClick={() => handleRepositorySelect(repository)}
                                                                >
                                                                    <div className="flex items-center justify-between">
                                                                        <div className="flex items-center space-x-3">
                                                                            <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                                                                repository.provider === 'github' ? 'bg-gray-100 text-gray-800' :
                                                                                repository.provider === 'gitlab' ? 'bg-orange-100 text-orange-800' :
                                                                                'bg-blue-100 text-blue-800'
                                                                            }`}>
                                                                                {repository.provider}
                                                                            </span>
                                                                            <div>
                                                                                <h4 className="font-medium text-gray-900">
                                                                                    {repository.name}
                                                                                </h4>
                                                                                <p className="text-sm text-gray-500">
                                                                                    Default branch: {repository.default_branch}
                                                                                </p>
                                                                            </div>
                                                                        </div>
                                                                        <div className="flex items-center space-x-2">
                                                                            {repository.private && (
                                                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                                                    Private
                                                                                </span>
                                                                            )}
                                                                            {data.repository_url === repository.url && (
                                                                                <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                                                    Selected
                                                                                </span>
                                                                            )}
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            ))}
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </div>

                                    {data.repository_url && (
                                        <form onSubmit={submit} className="space-y-6">
                                            <div>
                                                <h3 className="text-lg font-medium text-gray-900 mb-4">
                                                    Repository Details
                                                </h3>
                                                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                                    <div>
                                                        <label className="block text-sm font-medium text-gray-700">
                                                            Provider
                                                        </label>
                                                        <input
                                                            type="text"
                                                            value={data.provider}
                                                            readOnly
                                                            className="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 shadow-sm"
                                                        />
                                                    </div>
                                                    <div>
                                                        <label className="block text-sm font-medium text-gray-700">
                                                            Full Name
                                                        </label>
                                                        <input
                                                            type="text"
                                                            value={data.full_name}
                                                            readOnly
                                                            className="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 shadow-sm"
                                                        />
                                                    </div>
                                                    <div>
                                                        <label className="block text-sm font-medium text-gray-700">
                                                            Repository URL
                                                        </label>
                                                        <input
                                                            type="url"
                                                            value={data.repository_url}
                                                            readOnly
                                                            className="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 shadow-sm"
                                                        />
                                                    </div>
                                                    <div>
                                                        <label className="block text-sm font-medium text-gray-700">
                                                            Default Branch
                                                        </label>
                                                        <input
                                                            type="text"
                                                            value={data.default_branch}
                                                            readOnly
                                                            className="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 shadow-sm"
                                                        />
                                                    </div>
                                                </div>
                                            </div>

                                            <div className="flex items-center justify-end">
                                                <button
                                                    type="submit"
                                                    disabled={processing}
                                                    className="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50"
                                                >
                                                    Connect Repository
                                                </button>
                                            </div>
                                        </form>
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
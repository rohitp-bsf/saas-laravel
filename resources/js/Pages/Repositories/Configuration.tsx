import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';
import { PageProps } from '@/types';

interface Rule {
    id: number;
    code: string;
    name: string;
    category: string;
    default_severity: string;
    description: string;
    parameters: Record<string, any>;
    is_active: boolean;
}

interface Repository {
    id: number;
    full_name: string;
    configuration?: {
        rules_config: Record<string, any>;
        thresholds: Record<string, any>;
    };
}

interface Props extends PageProps {
    repository: Repository;
    rules: Record<string, Rule[]>;
    statistics: {
        total_rules: number;
        enabled_rules: number;
        disabled_rules: number;
        by_category: Record<string, any>;
        by_severity: Record<string, any>;
    };
    thresholds: {
        max_errors: number;
        max_warnings: number;
        block_on_failure: boolean;
    };
}

export default function Configuration({ repository, rules, statistics, thresholds }: Props) {
    const [activeTab, setActiveTab] = useState('rules');
    const [expandedCategories, setExpandedCategories] = useState<Record<string, boolean>>({});

    const { data, setData, patch, processing, errors } = useForm({
        rules_config: repository.configuration?.rules_config || {},
        thresholds: thresholds,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(route('repositories.configuration.update', repository.id));
    };

    const handleRuleToggle = (ruleCode: string, enabled: boolean) => {
        setData('rules_config', {
            ...data.rules_config,
            [ruleCode]: {
                ...data.rules_config[ruleCode],
                enabled,
            },
        });
    };

    const handleSeverityChange = (ruleCode: string, severity: string) => {
        setData('rules_config', {
            ...data.rules_config,
            [ruleCode]: {
                ...data.rules_config[ruleCode],
                severity,
            },
        });
    };

    const toggleCategory = (category: string) => {
        setExpandedCategories(prev => ({
            ...prev,
            [category]: !prev[category],
        }));
    };

    const resetToDefaults = () => {
        if (confirm('Are you sure you want to reset all configuration to defaults?')) {
            fetch(route('repositories.configuration.reset', repository.id), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
            }).then(() => {
                window.location.reload();
            });
        }
    };

    const getCategoryName = (category: string) => {
        const names: Record<string, string> = {
            style: 'Style & Formatting',
            performance: 'Performance',
            security: 'Security',
            best_practices: 'Best Practices',
        };
        return names[category] || category;
    };

    const getSeverityColor = (severity: string) => {
        const colors: Record<string, string> = {
            error: 'bg-red-100 text-red-800',
            warning: 'bg-yellow-100 text-yellow-800',
            info: 'bg-blue-100 text-blue-800',
        };
        return colors[severity] || 'bg-gray-100 text-gray-800';
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Configuration - {repository.full_name}
                    </h2>
                    <div className="space-x-2">
                        <button
                            onClick={resetToDefaults}
                            className="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded"
                        >
                            Reset to Defaults
                        </button>
                        <Link
                            href={route('repositories.show', repository.id)}
                            className="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded"
                        >
                            Back to Repository
                        </Link>
                    </div>
                </div>
            }
        >
            <Head title={`Configuration - ${repository.full_name}`} />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    {/* Statistics Overview */}
                    <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-4">
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <div className="text-sm font-medium text-gray-500">Total Rules</div>
                            <div className="text-2xl font-bold text-gray-900">{statistics.total_rules}</div>
                        </div>
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <div className="text-sm font-medium text-gray-500">Enabled</div>
                            <div className="text-2xl font-bold text-green-600">{statistics.enabled_rules}</div>
                        </div>
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <div className="text-sm font-medium text-gray-500">Disabled</div>
                            <div className="text-2xl font-bold text-red-600">{statistics.disabled_rules}</div>
                        </div>
                        <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                            <div className="text-sm font-medium text-gray-500">Categories</div>
                            <div className="text-2xl font-bold text-gray-900">{Object.keys(rules).length}</div>
                        </div>
                    </div>

                    {/* Tabs */}
                    <div className="bg-white shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-200">
                            <nav className="-mb-px flex">
                                <button
                                    onClick={() => setActiveTab('rules')}
                                    className={`py-2 px-4 border-b-2 font-medium text-sm ${
                                        activeTab === 'rules'
                                            ? 'border-blue-500 text-blue-600'
                                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                                    }`}
                                >
                                    Rules Configuration
                                </button>
                                <button
                                    onClick={() => setActiveTab('thresholds')}
                                    className={`py-2 px-4 border-b-2 font-medium text-sm ${
                                        activeTab === 'thresholds'
                                            ? 'border-blue-500 text-blue-600'
                                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                                    }`}
                                >
                                    Thresholds
                                </button>
                            </nav>
                        </div>

                        <form onSubmit={submit} className="p-6">
                            {activeTab === 'rules' && (
                                <div className="space-y-6">
                                    {Object.entries(rules).map(([category, categoryRules]) => (
                                        <div key={category} className="border border-gray-200 rounded-lg">
                                            <button
                                                type="button"
                                                onClick={() => toggleCategory(category)}
                                                className="w-full px-4 py-3 text-left bg-gray-50 hover:bg-gray-100 rounded-t-lg flex justify-between items-center"
                                            >
                                                <h3 className="text-lg font-medium text-gray-900">
                                                    {getCategoryName(category)}
                                                    <span className="ml-2 text-sm text-gray-500">
                                                        ({categoryRules.length} rules)
                                                    </span>
                                                </h3>
                                                <span className={`transform transition-transform ${
                                                    expandedCategories[category] ? 'rotate-180' : ''
                                                }`}>
                                                    ↓
                                                </span>
                                            </button>
                                            
                                            {(expandedCategories[category] !== false) && (
                                                <div className="p-4 space-y-4">
                                                    {categoryRules.map((rule) => {
                                                        const ruleConfig = data.rules_config[rule.code] || {
                                                            enabled: true,
                                                            severity: rule.default_severity,
                                                        };
                                                        
                                                        return (
                                                            <div key={rule.code} className="border border-gray-100 rounded p-4">
                                                                <div className="flex items-start justify-between">
                                                                    <div className="flex-1">
                                                                        <div className="flex items-center space-x-3">
                                                                            <input
                                                                                type="checkbox"
                                                                                checked={ruleConfig.enabled || false}
                                                                                onChange={(e) => handleRuleToggle(rule.code, e.target.checked)}
                                                                                className="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                                                            />
                                                                            <div>
                                                                                <h4 className="font-medium text-gray-900">
                                                                                    {rule.name} ({rule.code})
                                                                                </h4>
                                                                                <p className="text-sm text-gray-600 mt-1">
                                                                                    {rule.description}
                                                                                </p>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div className="ml-4">
                                                                        <select
                                                                            value={ruleConfig.severity || rule.default_severity}
                                                                            onChange={(e) => handleSeverityChange(rule.code, e.target.value)}
                                                                            disabled={!ruleConfig.enabled}
                                                                            className="rounded border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50 disabled:bg-gray-100"
                                                                        >
                                                                            <option value="error">Error</option>
                                                                            <option value="warning">Warning</option>
                                                                            <option value="info">Info</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}

                            {activeTab === 'thresholds' && (
                                <div className="space-y-6">
                                    <div>
                                        <h3 className="text-lg font-medium text-gray-900 mb-4">Review Thresholds</h3>
                                        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                            <div>
                                                <label className="block text-sm font-medium text-gray-700">
                                                    Maximum Errors
                                                </label>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    value={data.thresholds.max_errors}
                                                    onChange={(e) => setData('thresholds', {
                                                        ...data.thresholds,
                                                        max_errors: parseInt(e.target.value) || 0,
                                                    })}
                                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                />
                                                <p className="mt-1 text-sm text-gray-500">
                                                    Pull requests with more than this number of errors will fail
                                                </p>
                                            </div>
                                            <div>
                                                <label className="block text-sm font-medium text-gray-700">
                                                    Maximum Warnings
                                                </label>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    value={data.thresholds.max_warnings}
                                                    onChange={(e) => setData('thresholds', {
                                                        ...data.thresholds,
                                                        max_warnings: parseInt(e.target.value) || 0,
                                                    })}
                                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                />
                                                <p className="mt-1 text-sm text-gray-500">
                                                    Pull requests with more than this number of warnings will be flagged
                                                </p>
                                            </div>
                                        </div>
                                        <div className="mt-6">
                                            <label className="flex items-center">
                                                <input
                                                    type="checkbox"
                                                    checked={data.thresholds.block_on_failure}
                                                    onChange={(e) => setData('thresholds', {
                                                        ...data.thresholds,
                                                        block_on_failure: e.target.checked,
                                                    })}
                                                    className="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                                />
                                                <span className="ml-2 text-sm text-gray-700">
                                                    Block pull request merge when thresholds are exceeded
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            )}

                            <div className="flex justify-end space-x-3 pt-6 border-t">
                                <Link
                                    href={route('repositories.show', repository.id)}
                                    className="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded"
                                >
                                    Cancel
                                </Link>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded disabled:opacity-50"
                                >
                                    {processing ? 'Saving...' : 'Save Configuration'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
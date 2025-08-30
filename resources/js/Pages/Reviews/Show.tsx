import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Repository, Review, Finding, PageProps } from '@/types';

interface ReviewShowProps extends PageProps {
    repository: Repository;
    review: Review & {
        findings: Finding[];
    };
    report: {
        review_id: number;
        repository: string;
        pull_request_number: number;
        commit_sha: string;
        status: string;
        overall_result: string;
        started_at: string;
        completed_at: string;
        duration: number;
        summary: {
            files_analyzed: number;
            total_findings: number;
            error_count: number;
            warning_count: number;
            info_count: number;
        };
        findings: Finding[];
        statistics: {
            by_severity: Record<string, number>;
            by_category: Record<string, number>;
            by_file: Record<string, number>;
        };
        rule_violations: Array<{
            rule_code: string;
            rule_name: string;
            count: number;
            category: string;
        }>;
        file_analysis: Record<string, {
            findings_count: number;
            lines_analyzed: number;
            severity_breakdown: Record<string, number>;
        }>;
    };
}

export default function Show({ repository, review, report }: ReviewShowProps) {
    const [selectedFile, setSelectedFile] = useState<string>('all');
    const [selectedSeverity, setSelectedSeverity] = useState<string>('all');
    const [activeTab, setActiveTab] = useState<string>('findings');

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

    const getSeverityColor = (severity: string) => {
        switch (severity) {
            case 'error':
                return 'bg-red-100 text-red-800 border-red-200';
            case 'warning':
                return 'bg-yellow-100 text-yellow-800 border-yellow-200';
            case 'info':
                return 'bg-blue-100 text-blue-800 border-blue-200';
            default:
                return 'bg-gray-100 text-gray-800 border-gray-200';
        }
    };

    const getSeverityIcon = (severity: string) => {
        switch (severity) {
            case 'error':
                return '🔴';
            case 'warning':
                return '🟡';
            case 'info':
                return '🔵';
            default:
                return '📌';
        }
    };

    const formatDuration = (seconds: number) => {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes}m ${remainingSeconds}s`;
    };

    const filteredFindings = report.findings.filter(finding => {
        const fileMatch = selectedFile === 'all' || finding.file_path === selectedFile;
        const severityMatch = selectedSeverity === 'all' || finding.severity === selectedSeverity;
        return fileMatch && severityMatch;
    });

    const uniqueFiles = [...new Set(report.findings.map(f => f.file_path))];

    return (
        <AuthenticatedLayout
            header={
                <div className="flex justify-between items-center">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Review #{review.id}
                        </h2>
                        <p className="text-sm text-gray-600 mt-1">
                            {repository.full_name} • PR #{review.pull_request_number} • {review.commit_sha?.substring(0, 7)}
                        </p>
                    </div>
                    <div className="flex space-x-2">
                        <a
                            href={`/repositories/${repository.id}/reviews/${review.id}/download/json`}
                            className="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"
                            download
                        >
                            Download JSON
                        </a>
                        <a
                            href={`/repositories/${repository.id}/reviews/${review.id}/download/html`}
                            className="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:bg-green-700 active:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150"
                            download
                        >
                            Download HTML
                        </a>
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
            <Head title={`Review #${review.id} - ${repository.full_name}`} />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    {/* Status Overview */}
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="p-6">
                            <div className="flex items-center justify-between mb-6">
                                <div className="flex items-center space-x-4">
                                    <span className={`inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${getStatusColor(review.status)}`}>
                                        {review.status.replace('_', ' ')}
                                    </span>
                                    {review.overall_result && (
                                        <div className="flex items-center space-x-2">
                                            <span className="text-2xl">{getResultIcon(review.overall_result)}</span>
                                            <span className="text-lg font-semibold capitalize">{review.overall_result}</span>
                                        </div>
                                    )}
                                </div>
                                <div className="text-sm text-gray-500">
                                    Duration: {formatDuration(report.duration)}
                                </div>
                            </div>

                            {report.summary && (
                                <div className="grid grid-cols-2 md:grid-cols-5 gap-4">
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-gray-900">{report.summary.files_analyzed}</div>
                                        <div className="text-sm text-gray-600">Files Analyzed</div>
                                    </div>
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-gray-900">{report.summary.total_findings}</div>
                                        <div className="text-sm text-gray-600">Total Findings</div>
                                    </div>
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-red-600">{report.summary.error_count}</div>
                                        <div className="text-sm text-gray-600">Errors</div>
                                    </div>
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-yellow-600">{report.summary.warning_count}</div>
                                        <div className="text-sm text-gray-600">Warnings</div>
                                    </div>
                                    <div className="text-center">
                                        <div className="text-2xl font-bold text-blue-600">{report.summary.info_count}</div>
                                        <div className="text-sm text-gray-600">Info</div>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Tab Navigation */}
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div className="border-b border-gray-200">
                            <nav className="-mb-px flex space-x-8 px-6">
                                {[
                                    { id: 'findings', name: 'Findings', count: report.findings.length },
                                    { id: 'violations', name: 'Rule Violations', count: report.rule_violations.length },
                                    { id: 'files', name: 'File Analysis', count: Object.keys(report.file_analysis).length },
                                    { id: 'statistics', name: 'Statistics', count: null },
                                ].map((tab) => (
                                    <button
                                        key={tab.id}
                                        onClick={() => setActiveTab(tab.id)}
                                        className={`py-4 px-1 border-b-2 font-medium text-sm ${
                                            activeTab === tab.id
                                                ? 'border-indigo-500 text-indigo-600'
                                                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                                        }`}
                                    >
                                        {tab.name}
                                        {tab.count !== null && (
                                            <span className="ml-2 py-0.5 px-2 rounded-full text-xs bg-gray-100 text-gray-600">
                                                {tab.count}
                                            </span>
                                        )}
                                    </button>
                                ))}
                            </nav>
                        </div>

                        <div className="p-6">
                            {/* Findings Tab */}
                            {activeTab === 'findings' && (
                                <div>
                                    {/* Filters */}
                                    <div className="mb-6 flex flex-wrap gap-4">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-1">File:</label>
                                            <select
                                                value={selectedFile}
                                                onChange={(e) => setSelectedFile(e.target.value)}
                                                className="border-gray-300 rounded-md shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            >
                                                <option value="all">All Files</option>
                                                {uniqueFiles.map(file => (
                                                    <option key={file} value={file}>{file}</option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 mb-1">Severity:</label>
                                            <select
                                                value={selectedSeverity}
                                                onChange={(e) => setSelectedSeverity(e.target.value)}
                                                className="border-gray-300 rounded-md shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                            >
                                                <option value="all">All Severities</option>
                                                <option value="error">Error</option>
                                                <option value="warning">Warning</option>
                                                <option value="info">Info</option>
                                            </select>
                                        </div>
                                    </div>

                                    {/* Findings List */}
                                    {filteredFindings.length === 0 ? (
                                        <div className="text-center py-8 text-gray-500">
                                            {report.findings.length === 0 
                                                ? "🎉 No issues found! Great job!" 
                                                : "No findings match the selected filters."}
                                        </div>
                                    ) : (
                                        <div className="space-y-4">
                                            {filteredFindings.map((finding, index) => (
                                                <div key={index} className="border border-gray-200 rounded-lg p-4">
                                                    <div className="flex items-start justify-between">
                                                        <div className="flex-1">
                                                            <div className="flex items-center space-x-2 mb-2">
                                                                <span className="text-lg">{getSeverityIcon(finding.severity)}</span>
                                                                <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getSeverityColor(finding.severity)}`}>
                                                                    {finding.severity}
                                                                </span>
                                                                <span className="text-sm text-gray-500 font-mono">
                                                                    {finding.rule_code}
                                                                </span>
                                                            </div>
                                                            <h4 className="text-sm font-medium text-gray-900 mb-1">
                                                                {finding.message}
                                                            </h4>
                                                            <div className="text-sm text-gray-600 mb-2">
                                                                📄 <span className="font-mono">{finding.file_path}</span> 
                                                                <span className="mx-2">•</span>
                                                                Line {finding.line_number}
                                                            </div>
                                                            {finding.suggestion && (
                                                                <div className="bg-blue-50 border border-blue-200 rounded p-3 mt-2">
                                                                    <div className="text-sm text-blue-800">
                                                                        💡 <strong>Suggestion:</strong> {finding.suggestion}
                                                                    </div>
                                                                </div>
                                                            )}
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}

                            {/* Rule Violations Tab */}
                            {activeTab === 'violations' && (
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Rule Violations Summary</h3>
                                    {report.rule_violations.length === 0 ? (
                                        <div className="text-center py-8 text-gray-500">
                                            No rule violations found.
                                        </div>
                                    ) : (
                                        <div className="space-y-3">
                                            {report.rule_violations.map((violation, index) => (
                                                <div key={index} className="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                                    <div>
                                                        <div className="font-medium text-gray-900">{violation.rule_name}</div>
                                                        <div className="text-sm text-gray-600">
                                                            {violation.rule_code} • {violation.category}
                                                        </div>
                                                    </div>
                                                    <div className="text-right">
                                                        <div className="text-lg font-bold text-red-600">{violation.count}</div>
                                                        <div className="text-sm text-gray-500">violations</div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}

                            {/* File Analysis Tab */}
                            {activeTab === 'files' && (
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">File Analysis</h3>
                                    {Object.keys(report.file_analysis).length === 0 ? (
                                        <div className="text-center py-8 text-gray-500">
                                            No file analysis available.
                                        </div>
                                    ) : (
                                        <div className="space-y-4">
                                            {Object.entries(report.file_analysis).map(([filePath, analysis]) => (
                                                <div key={filePath} className="border border-gray-200 rounded-lg p-4">
                                                    <h4 className="font-medium text-gray-900 mb-3">📄 {filePath}</h4>
                                                    <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                                                        <div>
                                                            <div className="text-lg font-bold text-gray-900">{analysis.findings_count}</div>
                                                            <div className="text-sm text-gray-600">Findings</div>
                                                        </div>
                                                        <div>
                                                            <div className="text-lg font-bold text-gray-900">{analysis.lines_analyzed}</div>
                                                            <div className="text-sm text-gray-600">Lines</div>
                                                        </div>
                                                        <div>
                                                            <div className="text-lg font-bold text-red-600">{analysis.severity_breakdown.error || 0}</div>
                                                            <div className="text-sm text-gray-600">Errors</div>
                                                        </div>
                                                        <div>
                                                            <div className="text-lg font-bold text-yellow-600">{analysis.severity_breakdown.warning || 0}</div>
                                                            <div className="text-sm text-gray-600">Warnings</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}

                            {/* Statistics Tab */}
                            {activeTab === 'statistics' && (
                                <div>
                                    <h3 className="text-lg font-medium text-gray-900 mb-4">Review Statistics</h3>
                                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                                        {/* By Severity */}
                                        <div className="bg-gray-50 rounded-lg p-4">
                                            <h4 className="font-medium text-gray-900 mb-3">By Severity</h4>
                                            <div className="space-y-2">
                                                {Object.entries(report.statistics.by_severity).map(([severity, count]) => (
                                                    <div key={severity} className="flex justify-between">
                                                        <span className="capitalize">{severity}</span>
                                                        <span className="font-medium">{count}</span>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>

                                        {/* By Category */}
                                        <div className="bg-gray-50 rounded-lg p-4">
                                            <h4 className="font-medium text-gray-900 mb-3">By Category</h4>
                                            <div className="space-y-2">
                                                {Object.entries(report.statistics.by_category).map(([category, count]) => (
                                                    <div key={category} className="flex justify-between">
                                                        <span className="capitalize">{category.replace('_', ' ')}</span>
                                                        <span className="font-medium">{count}</span>
                                                    </div>
                                                ))}
                                            </div>
                                        </div>

                                        {/* By File */}
                                        <div className="bg-gray-50 rounded-lg p-4">
                                            <h4 className="font-medium text-gray-900 mb-3">Files with Most Issues</h4>
                                            <div className="space-y-2">
                                                {Object.entries(report.statistics.by_file)
                                                    .sort(([,a], [,b]) => b - a)
                                                    .slice(0, 5)
                                                    .map(([file, count]) => (
                                                    <div key={file} className="flex justify-between">
                                                        <span className="text-sm truncate">{file.split('/').pop()}</span>
                                                        <span className="font-medium">{count}</span>
                                                    </div>
                                                ))}
                                            </div>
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
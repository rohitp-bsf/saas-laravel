export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
}

export interface Repository {
    id: number;
    user_id: number;
    provider: string;
    repository_url: string;
    full_name: string;
    webhook_secret?: string;
    is_active: boolean;
    created_at: string;
    updated_at: string;
    configuration?: Configuration;
}

export interface Review {
    id: number;
    repository_id: number;
    pull_request_number: number;
    commit_sha?: string;
    base_branch: string;
    head_branch: string;
    status: 'pending' | 'in_progress' | 'completed' | 'failed';
    overall_result?: 'passed' | 'failed' | 'warning';
    started_at?: string;
    completed_at?: string;
    duration?: number;
    summary?: {
        files_analyzed: number;
        total_findings: number;
        error_count: number;
        warning_count: number;
        info_count: number;
    };
    created_at: string;
    updated_at: string;
    repository?: Repository;
    findings?: Finding[];
}

export interface Finding {
    id: number;
    review_id: number;
    rule_code: string;
    message: string;
    file_path: string;
    line_number: number;
    column_number?: number;
    severity: 'error' | 'warning' | 'info';
    suggestion?: string;
    created_at: string;
    updated_at: string;
    rule?: Rule;
}

export interface Rule {
    id: number;
    code: string;
    name: string;
    description: string;
    category: string;
    default_severity: 'error' | 'warning' | 'info';
    is_enabled: boolean;
    created_at: string;
    updated_at: string;
}

export interface Configuration {
    id: number;
    repository_id: number;
    rule_settings: Record<string, any>;
    global_settings: Record<string, any>;
    created_at: string;
    updated_at: string;
}

export interface OAuthToken {
    id: number;
    user_id: number;
    provider: string;
    access_token: string;
    refresh_token?: string;
    expires_at?: string;
    created_at: string;
    updated_at: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
};

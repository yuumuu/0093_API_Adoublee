export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'user';
    is_active: boolean;
    is_admin: boolean;
    initials: string;
    email_verified_at: string | null;
}

export interface FlashProps {
    success?: string | null;
    error?: string | null;
    status?: string | null;
    createdShareUrl?: string | null;
}

export type AnalysisStatus = 'queued' | 'processing' | 'done' | 'failed';

export type AiStatus = 'pending' | 'ok' | 'failed' | 'quota_exceeded';

export interface NotificationActivityItem {
    id: number;
    label: string;
    status: AnalysisStatus;
    ai_status?: AiStatus;
    source_name: string | null;
    report_id: number | null;
    created_at: string | null;
}

export interface OwnerRef {
    id: number;
    name: string;
    email: string;
}

export interface AiQuotaStatus {
    used: number;
    limit: number;
    allowed: boolean;
    reason: string | null;
    retry_after_at: string | null;
    timezone?: string;
    scope?: 'global' | 'user';
}

export interface SharedData {
    name: string;
    auth: {
        user: AuthUser | null;
    };
    notifications?: {
        active_count: number;
        recent: NotificationActivityItem[];
    };
    flash: FlashProps;
    [key: string]: unknown;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: PaginationLink[];
}

export interface SourceItem {
    id: number;
    user_id?: number;
    type: 'file' | 'link';
    name: string;
    original_name: string | null;
    source_url: string | null;
    columns: string[];
    row_count: number;
    status: string;
    created_at: string | null;
    user?: OwnerRef | null;
}

export interface SourceOption {
    id: number;
    name: string;
    row_count?: number;
    columns?: string[];
    user?: OwnerRef | null;
}

export interface ConfigItem {
    id: number;
    user_id?: number;
    name: string;
    key_columns: string[];
    normalize_case: boolean;
    normalize_trim: boolean;
    created_at: string | null;
    user?: OwnerRef | null;
}

export interface ConfigOption {
    id: number;
    name: string;
}

export interface ReportSummaryRef {
    id: number;
    title: string;
    duplicate_group_count?: number;
    affected_row_count?: number;
}

export interface AnalysisItem {
    id: number;
    user_id?: number;
    source_id: number | null;
    config_id: number | null;
    label: string;
    status: AnalysisStatus;
    ai_status: AiStatus;
    ai_error: string | null;
    ai_retry_after_at: string | null;
    ai_consent_at?: string | null;
    error_message: string | null;
    started_at: string | null;
    finished_at: string | null;
    created_at: string | null;
    user?: OwnerRef | null;
    source?: {
        id: number;
        name: string;
        row_count?: number;
        columns?: string[];
    } | null;
    config?: {
        id: number;
        name: string;
        key_columns?: string[];
        normalize_case?: boolean;
        normalize_trim?: boolean;
    } | null;
    report?: ReportSummaryRef | null;
}

export interface ReportItem {
    id: number;
    analysis_id: number;
    user_id?: number;
    title: string;
    notes: string | null;
    summary: string | null;
    ai_generated?: boolean;
    duplicate_group_count: number;
    affected_row_count: number;
    ai_model: string | null;
    created_at: string | null;
    user?: OwnerRef | null;
    analysis?: {
        id: number;
        label: string;
        status: AnalysisStatus;
        ai_status?: AiStatus;
        ai_error?: string | null;
        ai_retry_after_at?: string | null;
    } | null;
}

export interface ReportGroupItem {
    id: number;
    key_value: string;
    row_numbers: number[];
    row_count: number;
}

export interface ShareItem {
    id: number;
    user_id?: number;
    report_id: number;
    expires_at: string | null;
    revoked_at: string | null;
    is_active: boolean;
    is_revoked: boolean;
    is_expired: boolean;
    created_at: string | null;
    user?: OwnerRef | null;
    report?: { id: number; title: string } | null;
}

export interface PublicSharePayload {
    title: string;
    summary: string | null;
    ai_generated: boolean;
    duplicate_group_count: number;
    affected_row_count: number;
    notes: string | null;
}

export interface PublicShareGroupsPage {
    data: {
        id: number;
        key_value: string;
        row_numbers: number[];
        row_count: number;
    }[];
    per_page: number;
    next_cursor: string | null;
    prev_cursor: string | null;
    has_more: boolean;
}

export interface AdminUserItem {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'user';
    is_active: boolean;
    created_at: string | null;
}

export interface AuditLogItem {
    id: number;
    actor_id: number | null;
    actor_email: string | null;
    action: string;
    target_type: string;
    target_id: number;
    ip: string | null;
    created_at: string | null;
}

export interface ActivityBucket {
    label: string;
    short_label: string;
    analyses_done: number;
    duplicate_groups: number;
}

export interface DashboardSummary {
    period_label: string;
    sources_count: number;
    configs_count: number;
    analyses_count: number;
    reports_count: number;
    active_shares_count: number;
    active_jobs_count: number;
    total_rows_indexed: number;
    duplicate_groups_total: number;
    affected_rows_total: number;
    comparison: {
        prev_label: string | null;
        analyses_change_pct: number | null;
        duplicates_change_pct: number | null;
    };
    sparklines: {
        sources: number[];
        analyses: number[];
        duplicates: number[];
        reports: number[];
    };
    daily_activity: ActivityBucket[];
    weekly_activity: ActivityBucket[];
    status_breakdown: Array<{
        key: 'done' | 'processing' | 'queued' | 'failed';
        label: string;
        count: number;
    }>;
    source_composition: {
        file_count: number;
        link_count: number;
        total_count: number;
    };
    recent_sources: Array<{
        id: number;
        name: string;
        type: 'file' | 'link';
        row_count: number;
        columns_count: number;
        created_at: string | null;
        user?: OwnerRef | null;
    }>;
    top_reports: Array<{
        id: number;
        title: string;
        duplicate_group_count: number;
        affected_row_count: number;
        ai_model: string | null;
        user?: OwnerRef | null;
    }>;
    data_health: {
        status: 'healthy' | 'watch' | 'critical';
        clean_rate_pct: number;
        total_rows_scanned: number;
        affected_rows: number;
    };
    ai_quota: {
        used: number;
        limit: number;
        pct: number;
        timezone?: string;
        scope?: 'global' | 'user';
    };
    recent_analyses: AnalysisItem[];
}

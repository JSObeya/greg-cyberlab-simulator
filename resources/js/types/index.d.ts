export type RoleSlug = 'super_admin' | 'training_admin' | 'instructor' | 'trainee';

export interface User {
    id: number;
    name: string;
    email: string;
    role: RoleSlug;
    role_label: string;
    status: string;
    phone?: string | null;
    email_verified_at?: string | null;
    trainee_id?: number | null;
    trainee_code?: string | null;
    instructor_id?: number | null;
    staff_code?: string | null;
}

export interface AppConfig {
    institution_name: string;
    application_title: string;
    default_competency_threshold: number;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    lmsUnreadNotifications?: number;
    appConfig?: AppConfig;
    flash?: {
        success?: string | null;
        error?: string | null;
        status?: string | null;
    };
};

export interface LabComponentItem {
    id: number;
    component_key: string;
    name: string;
    category: string;
    icon: string;
    description: string;
    default_properties_json: Record<string, any>;
    allowed_ports_json: string[];
}

export interface FirewallRuleItem {
    id: string;
    priority: number;
    action: 'ALLOW' | 'DENY';
    protocol: 'TCP' | 'UDP' | 'ICMP' | 'ANY';
    source: string;
    destination: string;
    port: string;
    enabled: boolean;
    note?: string;
}

export interface EvidenceRecordItem {
    id: number;
    evidence_uid: string;
    source_tool: string;
    title: string;
    summary: string;
    payload_json: Record<string, any>;
    is_verified: boolean;
    captured_at: string;
}

export interface WorksheetQuestionItem {
    id: number;
    section_key: string;
    question_order: number;
    question_type: 'table' | 'mcq' | 'dropdown' | 'checkboxes' | 'short_text' | 'long_text' | 'matching' | 'classification' | 'drag_map' | 'evidence_drop';
    prompt: string;
    config_json: Record<string, any>;
    max_marks: number;
    assessment_category: string;
}

export interface AssessmentBreakdownItem {
    criterion_key: string;
    category: string;
    description: string;
    awarded: number;
    max_marks: number;
    met: boolean;
}

export interface AssessmentResultItem {
    id: number;
    lab_session_id: number;
    component_score: number;
    procedure_score: number;
    evidence_score: number;
    worksheet_score: number;
    recommendations_score: number;
    total_score: number;
    max_score: number;
    percentage: number;
    competency_threshold: number;
    status: string;
    is_overridden: boolean;
    override_score?: number | null;
    override_justification?: string | null;
    breakdown_json?: AssessmentBreakdownItem[];
    assessed_at?: string | null;
    feedback_entries?: Array<{
        id: number;
        feedback_text: string;
        created_at: string;
        instructor?: { user?: { name: string } };
    }>;
}

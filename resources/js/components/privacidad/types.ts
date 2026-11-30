export type Option = { value: string; label: string };

export type ArcoRow = {
    id: number;
    folio: string;
    right: string;
    right_label: string;
    holder: string;
    received_on: string;
    due_on: string;
    days_left: number;
    due_label: string;
    status: string;
    status_label: string;
    open: boolean;
};

export type AuditRow = {
    id: number;
    created_at: string | null;
    user: string;
    action: string;
    action_label: string;
    description: string;
    ip_address: string | null;
};

export type NoticeSummary = {
    id: number;
    version: string;
    status: string;
    status_label: string;
    published_at: string | null;
    retired_at: string | null;
    created_at: string | null;
    author: string | null;
};

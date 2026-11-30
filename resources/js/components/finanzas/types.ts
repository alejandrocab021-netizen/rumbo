export type Option = { value: string; label: string };

export type MovementType = "ingreso" | "egreso";

export type Movement = {
    id: number;
    type: MovementType;
    amount: number;
    date: string;
    category: string;
    category_label: string;
    concept: string;
    party: string | null;
    resident: { id: number; folio: string; name: string } | null;
    voucher_type: string;
    voucher_label: string;
    has_attachment: boolean;
    receipt: { id: number; folio: string; cancelled: boolean } | null;
    cancelled: boolean;
    cancel_reason: string | null;
};

export type Receipt = {
    id: number;
    folio: string;
    date: string;
    received_from: string;
    amount: number;
    amount_words: string;
    concept: string;
    legend: string | null;
    cancelled: boolean;
    cancelled_at: string | null;
    cancelled_by: string | null;
    cancel_reason: string | null;
};

export type CategoryAmount = {
    category: string;
    label: string;
    amount: number;
};

export type MonthSummary = {
    income: number;
    expense: number;
    balance: number;
    budget: number;
    budget_used_percent: number | null;
    count: number;
    income_by_category: CategoryAmount[];
    expense_by_category: CategoryAmount[];
};

export type Closure = {
    id: number;
    year: number;
    month: number;
    label: string;
    total_income: number;
    total_expense: number;
    movements_count: number;
    pdf_hash: string;
    closed_at: string;
    closed_by: string | null;
    signed: boolean;
    signed_at: string | null;
    signed_by: string | null;
    signed_ip: string | null;
    awaiting_signature: boolean;
};

export type Asset = {
    id: number;
    name: string;
    category: string;
    category_label: string;
    value: number;
    acquired_on: string | null;
    location: string | null;
    condition: string;
    condition_label: string;
    notes: string | null;
};

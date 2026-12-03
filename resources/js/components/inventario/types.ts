export type Option = { value: string; label: string };
export type IdOption = { value: number; label: string };
export type CategoryOption = IdOption & { tracks_expiry?: boolean };

export type Item = {
    id: number;
    name: string;
    category_id: number;
    category: string | null;
    tracks_expiry: boolean;
    unit: string;
    unit_label: string;
    stock: number;
    min_stock: number;
    below_minimum: boolean;
    next_expiry: string | null;
    location: string | null;
    notes: string | null;
    active: boolean;
};

export type Lot = {
    id: number;
    lot_code: string | null;
    expires_on: string | null;
    expiry_status: "vigente" | "por_caducar" | "caducado" | null;
    received_on: string;
    quantity: number;
};

export type Movement = {
    id: number;
    type: "entrada" | "salida";
    reason: string;
    reason_label: string;
    quantity: number;
    date: string;
    lot_code: string | null;
    expires_on: string | null;
    user: string | null;
    notes: string | null;
};

export type ItemOptions = {
    categories: CategoryOption[];
    units: Option[];
    entry_reasons: Option[];
    exit_reasons: Option[];
};

export type Asset = {
    id: number;
    folio: string;
    name: string;
    category_id: number;
    category: string | null;
    serial: string | null;
    value: number;
    acquired_on: string | null;
    location: string | null;
    status: string;
    status_label: string;
    condition: string;
    condition_label: string;
    responsible_id: number | null;
    responsible: string | null;
    due_on: string | null;
    overdue: boolean;
    notes: string | null;
};

export type AssetEvent = {
    id: number;
    status: string;
    status_label: string;
    responsible: string | null;
    user: string | null;
    date: string;
    notes: string | null;
};

export type AssetOptions = {
    categories: IdOption[];
    statuses: Option[];
    conditions: Option[];
    staff: IdOption[];
};

export const assetStatusTone = {
    disponible: "success",
    en_uso: "info",
    prestado: "warning",
    reparacion: "warning",
    baja: "neutral",
} as const;

export function formatQty(n: number): string {
    return n.toLocaleString("es-MX", { maximumFractionDigits: 2 });
}

export function today(): string {
    const d = new Date();
    const pad = (n: number) => String(n).padStart(2, "0");
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/** Tono de aviso para una fecha de caducidad: rojo si ya pasó, ámbar si faltan 30 días o menos. */
export function expiryTone(date: string | null) {
    if (!date) return null;
    const days = (new Date(date).getTime() - Date.now()) / 86_400_000;
    if (days < -1) return "danger" as const;
    if (days <= 30) return "warning" as const;
    return null;
}

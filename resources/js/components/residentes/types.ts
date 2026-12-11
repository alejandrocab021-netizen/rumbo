export type Option<T = string> = { value: T; label: string };
export type StaffOption = Option<number> & { role: string };

export type ResidentDetail = {
    id: number;
    folio: string;
    full_name: string;
    age: number | null;
    birth_date: string | null;
    sex: string | null;
    phone: string | null;
    email: string | null;
    curp: string | null;
    has_photo: boolean;
    address: string | null;
    status: string;
    status_label: string;
    is_active: boolean;
    admission_date: string;
    admission_type: string | null;
    area: string | null;
    bed_id: number | null;
    bed: string | null;
    therapist_id: number | null;
    therapist: string | null;
    physician_id: number | null;
    physician: string | null;
    monthly_fee: string | null;
    family: {
        name: string;
        relationship: string | null;
        phone: string | null;
    }[];
    program_weeks: number;
    planned_discharge_date: string | null;
    discharge_date: string | null;
    discharge_reason: string | null;
    primary_substance: string | null;
    admission_reason: string | null;
};

export type PlanItem = {
    id: number;
    therapy_type: string;
    therapy_label: string;
    responsible_id: number | null;
    responsible: string | null;
    frequency: string;
    status: string;
    status_label: string;
};

export type SessionRow = {
    id: number;
    date: string;
    time: string | null;
    type_label: string;
    therapist: string | null;
    attendance: string;
    attendance_label: string;
    can_view_note: boolean;
};

export type MedicationSlot = {
    prescription_id: number;
    resident_id: number;
    medication: string;
    dose: string;
    time: string;
    status: 'administrado' | 'pendiente' | 'omitido';
    status_label: string;
    administered_by: string | null;
    administered_at: string | null;
    notes: string | null;
};

export type PrescriptionRow = {
    id: number;
    medication: string;
    dose: string;
    schedule: string[];
    start_date: string;
    end_date: string | null;
    instructions: string | null;
    active: boolean;
    prescriber: string | null;
    inventory_item_id: number | null;
    /** Lo surtido desde el inventario (solo si el usuario puede surtir y la receta ya tiene artículo). */
    dispensed: {
        item: string;
        unit: string;
        quantity: number;
        last: string | null;
    } | null;
};

/** Artículo consumible del inventario para surtir una receta, con sus lotes disponibles (FEFO). */
export type InventoryOption = {
    id: number;
    name: string;
    category: string;
    unit: string;
    stock: number;
    lots: {
        id: number;
        code: string | null;
        expires_on: string | null;
        quantity: number;
    }[];
};

export type ConsentRow = {
    id: number;
    type: string;
    label: string;
    granted: boolean;
    notice_version: string | null;
    granted_at: string | null;
    revoked_at: string | null;
    detail: string | null;
    partial: boolean;
    has_signature: boolean;
};

export type Vital = { key: string; label: string; value: string };

export type MedicalHistoryData = {
    blood_type: string | null;
    allergies: string | null;
    chronic_conditions: string | null;
    current_medications: string | null;
    surgical_history: string | null;
    psychiatric_history: string | null;
    family_history: string | null;
    substance_history: string | null;
    notes: string | null;
    updated_by: string | null;
    updated_at: string | null;
};

export type MedicalAssessmentRow = {
    id: number;
    session_id: number;
    date: string | null;
    type_label: string | null;
    physician: string | null;
    vitals: Vital[];
    diagnosis: string | null;
    withdrawal_risk: string | null;
    withdrawal_label: string | null;
};

export type MedicalData = {
    history: MedicalHistoryData | null;
    fields: Option<keyof MedicalHistoryData>[];
    bloodTypes: string[];
    assessments: MedicalAssessmentRow[];
};

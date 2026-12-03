export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /** Rol en el centro activo (admin, consejo, comite, terapeuta, medico, administrativo, voluntario). */
    role: string | null;
    role_label: string | null;
    /** Permisos del usuario en el centro activo, p. ej. 'finance.manage'. */
    permissions: string[];
};

export type Organization = {
    id: number;
    slug: string;
    name: string;
    short_name: string;
    system_name: string | null;
    legal_name: string | null;
    logo_url: string | null;
    modules: Record<
        'residencia' | 'finanzas' | 'personal' | 'comite' | 'inventario',
        boolean
    >;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

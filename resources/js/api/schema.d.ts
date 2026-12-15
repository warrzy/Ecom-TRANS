/**
 * Fichier généré par `npm run api:types` depuis docs/api/openapi.yaml. Ne pas modifier.
 */

export type ApiError = {
    message: string;
    code: string;
    errors?: Record<string, string[]>;
};

export type PageMeta = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
};

export type PageLinks = {
    prev: string | null;
    next: string | null;
};

export type TwoFactorChallenge = {
    two_factor_required: true;
    challenge_token: string;
    expires_in: number;
};

export type Token = {
    token: string;
    token_type: "Bearer";
    expires_at: string | null;
    user: User;
};

export type User = {
    id: string;
    first_name: string;
    last_name: string;
    full_name: string;
    email: string | null;
    email_verified?: boolean;
    phone: string | null;
    phone_display?: string | null;
    phone_verified?: boolean;
    avatar_url?: string | null;
    account_type: "traveler" | "company_manager" | "employee" | "platform_admin";
    country_code?: string | null;
    city?: string | null;
    locale?: string;
    timezone?: string;
    two_factor_enabled: boolean;
    two_factor_required: boolean;
    platform_role?: string | null;
    preferences?: Record<string, unknown>;
};

export type Device = {
    id: number;
    name: string;
    device_id?: string | null;
    platform?: string | null;
    ip_address?: string | null;
    last_used_at?: string | null;
    expires_at?: string | null;
    created_at: string;
    current: boolean;
};

export type WebSession = {
    id: string;
    browser?: string | null;
    platform?: string | null;
    ip_address?: string | null;
    last_activity_at: string;
};

export type CompanyMembership = {
    id: string;
    name: string;
    country_code?: string;
    currency?: string;
    timezone?: string;
    function: string;
    function_label: string;
    kind: "member" | "support";
    status: "active" | "suspended";
    usable: boolean;
    expires_at?: string | null;
    remembered: boolean;
};

export type CompanyContext = {
    company: {
        id: string;
        name: string;
        country_code: string;
        currency: string;
        timezone: string;
    };
    function: string;
    function_label: string;
    support: boolean;
    expires_at?: string | null;
    permissions: string[];
};

export type Member = {
    id: number;
    user_id: string;
    name: string;
    initials?: string;
    avatar_url?: string | null;
    email?: string | null;
    phone?: string | null;
    function: string;
    roles: {
        id: number;
        label: string;
        system: boolean;
    }[];
    status: "active" | "suspended" | "revoked";
    status_label: string;
    status_reason?: string | null;
    kind: "member" | "support";
    joined_at?: string | null;
    expires_at?: string | null;
    last_active_at?: string | null;
};

export type Invitation = {
    id: number;
    name?: string | null;
    email?: string | null;
    phone?: string | null;
    role: string;
    state: "pending" | "expired" | "accepted" | "revoked";
    expires_at: string;
    created_at?: string | null;
    accepted_at?: string | null;
    revoked_at?: string | null;
    channel?: "email" | "sms" | "none";
};

export type Role = {
    id: number;
    name: string;
    label: string;
    description?: string | null;
    system: boolean;
    permissions: string[];
    members: number;
};

export type PermissionCatalog = {
    actions: Record<string, string>;
    resources: {
        resource: string;
        label: string;
        group: string;
        available: boolean;
        permissions: string[];
    }[];
};

/** Opérations de l’API v1, indexées par operationId. */
export interface ApiOperations {
    getHealth: {
        method: "GET";
        path: "/health";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            status: "ok" | "degraded";
            app: string;
            api_version: string;
            checks: Record<string, boolean>;
            time: string;
        };
        auth: false;
    };
    issueToken: {
        method: "POST";
        path: "/auth/token";
        params: Record<string, never>;
        query: Record<string, never>;
        body: {
            identifier: string;
            password: string;
            device_name: string;
            device_id?: string;
            platform?: "android" | "ios" | "web" | "windows" | "pwa";
        };
        response: {
            data: Token;
        };
        auth: false;
    };
    completeTwoFactor: {
        method: "POST";
        path: "/auth/two-factor";
        params: Record<string, never>;
        query: Record<string, never>;
        body: {
            challenge_token: string;
            code?: string;
            recovery_code?: string;
        };
        response: {
            data: Token;
        };
        auth: false;
    };
    registerTraveler: {
        method: "POST";
        path: "/auth/register";
        params: Record<string, never>;
        query: Record<string, never>;
        body: {
            first_name: string;
            last_name: string;
            email?: string;
            phone?: string;
            country_code: "BF" | "ML" | "NE" | "BJ" | "TG" | "CI";
            password: string;
            password_confirmation: string;
            terms: boolean;
        };
        response: {
            data: {
                user: User;
            };
        };
        auth: false;
    };
    forgotPassword: {
        method: "POST";
        path: "/auth/password/forgot";
        params: Record<string, never>;
        query: Record<string, never>;
        body: {
            identifier: string;
        };
        response: {
            data: {
                message: string;
                next: "email" | "code";
            };
        };
        auth: false;
    };
    logout: {
        method: "POST";
        path: "/auth/logout";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            data: {
                message: string;
            };
        };
        auth: true;
    };
    getMe: {
        method: "GET";
        path: "/me";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            data: User;
        };
        auth: true;
    };
    updateMe: {
        method: "PATCH";
        path: "/me";
        params: Record<string, never>;
        query: Record<string, never>;
        body: {
            first_name: string;
            last_name: string;
            email?: string;
            phone?: string;
            country_code?: string;
            city?: string;
            locale: "fr" | "en";
            timezone: string;
            notifications?: Record<string, boolean>;
            display?: Record<string, string>;
        };
        response: {
            data: User;
        };
        auth: true;
    };
    listDevices: {
        method: "GET";
        path: "/me/devices";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            data: Device[];
        };
        auth: true;
    };
    revokeDevice: {
        method: "DELETE";
        path: "/me/devices/{device}";
        params: { device: number };
        query: Record<string, never>;
        body: undefined;
        response: {
            data: {
                message: string;
            };
        };
        auth: true;
    };
    listSessions: {
        method: "GET";
        path: "/me/sessions";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            data: WebSession[];
        };
        auth: true;
    };
    getPermissionCatalog: {
        method: "GET";
        path: "/permissions";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            data: PermissionCatalog;
        };
        auth: true;
    };
    listCompanies: {
        method: "GET";
        path: "/companies";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            data: CompanyMembership[];
        };
        auth: true;
    };
    activateCompany: {
        method: "POST";
        path: "/companies/{company}/activate";
        params: { company: string };
        query: Record<string, never>;
        body: undefined;
        response: {
            data: CompanyContext;
        };
        auth: true;
    };
    getCompanyContext: {
        method: "GET";
        path: "/company";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            data: CompanyContext;
        };
        auth: true;
    };
    listMembers: {
        method: "GET";
        path: "/company/members";
        params: Record<string, never>;
        query: { q?: string; role?: string; status?: "active" | "suspended" | "revoked"; sort?: "name" | "-name" | "joined_at" | "-joined_at" | "last_active_at" | "-last_active_at"; per_page?: number; page?: number };
        body: undefined;
        response: {
            data: Member[];
            meta: PageMeta;
            links: PageLinks;
        };
        auth: true;
    };
    getMember: {
        method: "GET";
        path: "/company/members/{member}";
        params: { member: number };
        query: Record<string, never>;
        body: undefined;
        response: {
            data: Member & {
                permissions: string[];
            };
        };
        auth: true;
    };
    updateMemberRoles: {
        method: "PUT";
        path: "/company/members/{member}/roles";
        params: { member: number };
        query: Record<string, never>;
        body: {
            roles: number[];
        };
        response: {
            data: Member;
        };
        auth: true;
    };
    updateMemberStatus: {
        method: "POST";
        path: "/company/members/{member}/status";
        params: { member: number };
        query: Record<string, never>;
        body: {
            status: "active" | "suspended" | "revoked";
            reason?: string;
        };
        response: {
            data: Member;
        };
        auth: true;
    };
    listInvitations: {
        method: "GET";
        path: "/company/invitations";
        params: Record<string, never>;
        query: { per_page?: number; page?: number };
        body: undefined;
        response: {
            data: Invitation[];
            meta: PageMeta;
            links: PageLinks;
        };
        auth: true;
    };
    createInvitation: {
        method: "POST";
        path: "/company/invitations";
        params: Record<string, never>;
        query: Record<string, never>;
        body: {
            first_name?: string;
            last_name?: string;
            email?: string;
            phone?: string;
            role: string;
        };
        response: {
            data: Invitation;
        };
        auth: true;
    };
    resendInvitation: {
        method: "POST";
        path: "/company/invitations/{invitation}/resend";
        params: { invitation: number };
        query: Record<string, never>;
        body: undefined;
        response: {
            data: Invitation;
        };
        auth: true;
    };
    cancelInvitation: {
        method: "DELETE";
        path: "/company/invitations/{invitation}";
        params: { invitation: number };
        query: Record<string, never>;
        body: undefined;
        response: {
            data: Invitation;
        };
        auth: true;
    };
    listRoles: {
        method: "GET";
        path: "/company/roles";
        params: Record<string, never>;
        query: Record<string, never>;
        body: undefined;
        response: {
            data: Role[];
        };
        auth: true;
    };
    createRole: {
        method: "POST";
        path: "/company/roles";
        params: Record<string, never>;
        query: Record<string, never>;
        body: {
            label: string;
            description?: string;
            permissions: string[];
        };
        response: {
            data: Role;
        };
        auth: true;
    };
    updateRole: {
        method: "PUT";
        path: "/company/roles/{role}";
        params: { role: number };
        query: Record<string, never>;
        body: {
            label: string;
            description?: string;
            permissions: string[];
        };
        response: {
            data: Role;
        };
        auth: true;
    };
    deleteRole: {
        method: "DELETE";
        path: "/company/roles/{role}";
        params: { role: number };
        query: Record<string, never>;
        body: undefined;
        response: {
            data: {
                message: string;
            };
        };
        auth: true;
    };
}

export type OperationId = keyof ApiOperations;

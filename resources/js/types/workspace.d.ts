export interface Option {
    value: string;
    label: string;
}

export interface MemberRoleRef {
    id: number;
    label: string;
    system: boolean;
}

export interface Member {
    id: number;
    user_id: string;
    name: string;
    initials: string;
    avatar_url: string | null;
    email: string | null;
    phone: string | null;
    function: string;
    roles: MemberRoleRef[];
    status: 'active' | 'suspended' | 'revoked';
    status_label: string;
    status_reason: string | null;
    kind: 'member' | 'support';
    joined_at: string | null;
    expires_at: string | null;
    last_active_at: string | null;
}

export interface Invitation {
    id: number;
    name: string | null;
    email: string | null;
    phone: string | null;
    role: string;
    state: 'pending' | 'expired' | 'accepted' | 'revoked';
    expires_at: string;
    created_at: string | null;
    accepted_at: string | null;
    revoked_at: string | null;
}

export interface RoleItem {
    id: number;
    name: string;
    label: string;
    description: string | null;
    system: boolean;
    permissions: string[];
    members: number;
}

export interface CatalogResource {
    resource: string;
    label: string;
    group: string;
    available: boolean;
    actions: { permission: string; action: string; label: string }[];
}

export interface AuditEntry {
    id: string;
    action: string;
    label: string;
    actor: string;
    properties: Record<string, unknown>;
    ip_address: string | null;
    created_at: string;
}

export interface PageMeta {
    current_page: number;
    last_page: number;
    total: number;
    per_page?: number;
}

export interface PageLinks {
    prev: string | null;
    next: string | null;
}

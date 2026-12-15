export interface AuthUser {
    id: string;
    first_name: string;
    last_name: string;
    full_name: string;
    initials: string;
    email: string | null;
    avatar_url: string | null;
    account_type: 'traveler' | 'company_manager' | 'employee' | 'platform_admin';
    account_type_label: string;
    email_verified: boolean;
    phone_verified: boolean;
    two_factor_enabled: boolean;
}

export interface PhoneCountry {
    code: string;
    label: string;
    dial_code: string;
    example: string;
}

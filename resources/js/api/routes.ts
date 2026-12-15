// Fichier généré par `npm run api:types`. Ne pas modifier.
import type { OperationId } from './schema';

export const routes: Record<OperationId, { method: string; path: string; auth: boolean }> = {
    "getHealth": {
        "method": "GET",
        "path": "/health",
        "auth": false
    },
    "issueToken": {
        "method": "POST",
        "path": "/auth/token",
        "auth": false
    },
    "completeTwoFactor": {
        "method": "POST",
        "path": "/auth/two-factor",
        "auth": false
    },
    "registerTraveler": {
        "method": "POST",
        "path": "/auth/register",
        "auth": false
    },
    "forgotPassword": {
        "method": "POST",
        "path": "/auth/password/forgot",
        "auth": false
    },
    "logout": {
        "method": "POST",
        "path": "/auth/logout",
        "auth": true
    },
    "getMe": {
        "method": "GET",
        "path": "/me",
        "auth": true
    },
    "updateMe": {
        "method": "PATCH",
        "path": "/me",
        "auth": true
    },
    "listDevices": {
        "method": "GET",
        "path": "/me/devices",
        "auth": true
    },
    "revokeDevice": {
        "method": "DELETE",
        "path": "/me/devices/{device}",
        "auth": true
    },
    "listSessions": {
        "method": "GET",
        "path": "/me/sessions",
        "auth": true
    },
    "getPermissionCatalog": {
        "method": "GET",
        "path": "/permissions",
        "auth": true
    },
    "listCompanies": {
        "method": "GET",
        "path": "/companies",
        "auth": true
    },
    "activateCompany": {
        "method": "POST",
        "path": "/companies/{company}/activate",
        "auth": true
    },
    "getCompanyContext": {
        "method": "GET",
        "path": "/company",
        "auth": true
    },
    "listMembers": {
        "method": "GET",
        "path": "/company/members",
        "auth": true
    },
    "getMember": {
        "method": "GET",
        "path": "/company/members/{member}",
        "auth": true
    },
    "updateMemberRoles": {
        "method": "PUT",
        "path": "/company/members/{member}/roles",
        "auth": true
    },
    "updateMemberStatus": {
        "method": "POST",
        "path": "/company/members/{member}/status",
        "auth": true
    },
    "listInvitations": {
        "method": "GET",
        "path": "/company/invitations",
        "auth": true
    },
    "createInvitation": {
        "method": "POST",
        "path": "/company/invitations",
        "auth": true
    },
    "resendInvitation": {
        "method": "POST",
        "path": "/company/invitations/{invitation}/resend",
        "auth": true
    },
    "cancelInvitation": {
        "method": "DELETE",
        "path": "/company/invitations/{invitation}",
        "auth": true
    },
    "listRoles": {
        "method": "GET",
        "path": "/company/roles",
        "auth": true
    },
    "createRole": {
        "method": "POST",
        "path": "/company/roles",
        "auth": true
    },
    "updateRole": {
        "method": "PUT",
        "path": "/company/roles/{role}",
        "auth": true
    },
    "deleteRole": {
        "method": "DELETE",
        "path": "/company/roles/{role}",
        "auth": true
    }
};

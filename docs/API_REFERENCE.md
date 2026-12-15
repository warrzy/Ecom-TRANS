# Référence de l'API v1

Contrat complet : [`docs/api/openapi.yaml`](api/openapi.yaml) (OpenAPI 3.1, importable dans Postman, Insomnia ou Redocly). Base : `/api/v1`. Format et codes d'erreur : [API_STRATEGY.md](API_STRATEGY.md).

| Méthode | Chemin | Opération | Accès |
| --- | --- | --- | --- |
| GET | `/health` | `getHealth` | public |
| POST | `/auth/token` | `issueToken` | public (limité) |
| POST | `/auth/two-factor` | `completeTwoFactor` | public (défi) |
| POST | `/auth/register` | `registerTraveler` | public (limité) |
| POST | `/auth/password/forgot` | `forgotPassword` | public (limité) |
| POST | `/auth/logout` | `logout` | jeton |
| GET, PATCH | `/me` | `getMe`, `updateMe` | jeton |
| GET | `/me/devices` | `listDevices` | jeton |
| DELETE | `/me/devices/{device}` | `revokeDevice` | jeton |
| GET | `/me/sessions` | `listSessions` | jeton |
| GET | `/permissions` | `getPermissionCatalog` | jeton |
| GET | `/companies` | `listCompanies` | jeton |
| POST | `/companies/{company}/activate` | `activateCompany` | jeton + appartenance |
| GET | `/company` | `getCompanyContext` | compagnie active |
| GET | `/company/members` | `listMembers` | `members.view` |
| GET | `/company/members/{member}` | `getMember` | `members.view` |
| PUT | `/company/members/{member}/roles` | `updateMemberRoles` | `members.update` + garde-fous |
| POST | `/company/members/{member}/status` | `updateMemberStatus` | `members.update` / `members.delete` |
| GET, POST | `/company/invitations` | `listInvitations`, `createInvitation` | `members.view`, `members.create` |
| POST | `/company/invitations/{invitation}/resend` | `resendInvitation` | `members.create` |
| DELETE | `/company/invitations/{invitation}` | `cancelInvitation` | `members.create` |
| GET, POST | `/company/roles` | `listRoles`, `createRole` | `roles.view`, `roles.create` |
| PUT, DELETE | `/company/roles/{role}` | `updateRole`, `deleteRole` | `roles.update`, `roles.delete` |

Exemple (curl) :

```bash
TOKEN=$(curl -s -X POST https://<hôte>/api/v1/auth/token -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"identifier":"guichet@example.com","password":"…","device_name":"Caisse Gare centrale","platform":"android"}' | jq -r .data.token)
curl -s https://<hôte>/api/v1/company/members?status=active -H "Authorization: Bearer $TOKEN" -H 'X-Company: <uuid>' -H 'Accept: application/json'
```

Client TypeScript : `resources/js/api/client.ts` (`createApiClient({ baseUrl, getToken, getCompany }).call('listMembers', { query })`).

# JSON API

The base exposes an opt-in JSON API on [API Platform](https://api-platform.com/) 5. Platform wiring lives in `src/ApiPlatform/` (CRUD ACL, association ids, `User`/`Admin` scope, `Config`/`Settings` singleton). A clone publishes domain entities with `#[ApiResource]` and groups; it does not edit that folder or the platform entities.

## Platform resources

| Resource | CRUD key | Notes |
| --- | --- | --- |
| `GET`/`PATCH /api/config` | `crud_config` | Feature toggles. Same singleton row as Settings. |
| `GET`/`PATCH /api/settings` | `crud_settings` | Branding. Same singleton row as Config. |
| `GET /api/users` | `crud_user` | Non-admin users. Hidden when `enablePublic` is off. Read-only. Groups `user:read`. |
| `GET /api/admins` | `crud_admin` | Admin users. Read-only. Groups `admin:read`. |
| `GET /api/roles` | `crud_role` | Read-only. |

`password` is never serialized. `EmailTemplate` and `ApiToken` are not API resources (admin / `POST /api/auth/token`). Shared `User` fields use both `user:read` and `admin:read`; a field for one side uses only that group. Associations serialize as ids.

Operations without `security` map to `crud_<shortName>` (class name if omitted). If `detail`/`edit` ids are missing, the mapper falls back to `crud_<entity>`; otherwise access is denied. Several CRUDs on one entity use several `#[ApiResource(shortName: …)]`.

## Flags and routing

- `AppConfig.enableApi` is independent of `enablePublic`. When it is off, every `api` firewall request returns **404** `application/problem+json` (`ApiAccessSubscriber`).
- Firewall `api` (`^/api` except `/api/docs`) is **stateless**. `/api/docs` stays on `main` so the session chrome can hide Home/login for admins. Firewall `main` still handles session login and EasyAdmin.
- `POST /api/auth/token` and `/api/docs` are public. Other `^/api` routes require a Bearer token.
- CORS origins come from `CORS_ALLOW_ORIGIN`. Default format is `application/json` (no GraphQL, Hydra, or JSON-LD). Null fields are serialized (`skip_null_values: false`).
- `/api/docs` is available when the API is on. OpenAPI `title` is `API` plus `AppConfig.appName`. The page extends `templates/layout/base.html.twig`; Home/login appear when `enablePublic` is on and the visitor is not `ROLE_ADMIN`.

## Tokens

`App\Entity\ApiToken` stores `tokenHash` for a `User`. The plaintext secret is shown once (admin flash or mint response). `ApiTokenHandler` rejects revoked, expired, inactive, and unverified accounts. Admin revokes a live token (`crud_apiToken_revoke`); delete is allowed only after revocation. `crud_apiToken` scopes the CRUD to the current user's tokens; `crud_apiToken_allUsers` lists every token.

Mint:

```http
POST /api/auth/token
Content-Type: application/json

{"email":"user@example.com","password":"…","name":"SPA"}
```

Integrations use a service `User` and a token created in the admin CRUD (`crud_apiToken`) or minted with `POST /api/auth/token`. Permissions are those of the user's `Role`, not `ROLE_ADMIN`.

## Clone recipe

On a clone, leave `src/ApiPlatform/`, `User`, `Role`, `Config`, and the factory alone. Product work stays in new files so a base merge stays small.

1. Enable **Enable API** in Config.
2. Create a token in admin or mint one with email/password.
3. Add a domain entity and its repository as new files under `src/Entity/` and `src/Repository/`. Do not add product columns to `User` / `Role` / `Config`; hang extra data off a related entity and publish that resource.
4. Mark the entity and groups. Doctrine `auto_mapping` applies `NotNull`/`Length`; extra CRUD rules (`NotBlank`, ranges, email…) belong on the entity as `#[Assert]`:

```php
#[ApiResource(
    normalizationContext: ['groups' => ['product:read']],
    denormalizationContext: ['groups' => ['product:write']],
)]
class Product
{
    #[Groups(['product:read', 'product:write'])]
    private ?string $name = null;
}
```

5. Keep a matching `ProductCrudController` in `Cruds/Project/` so `crud_product*` exists, then run `app:update-permissions`. ACL is automatic from `shortName` / class name.
6. Custom operations: set `security` on the operation. Product API controllers go in `src/Controller/Api/Project/`; providers, processors, and query extensions in `src/ApiPlatform/Project/`.
7. Call `GET /api/products` with `Authorization: Bearer <token>`.

See [permissions](05-permissions.md), [configuration](03-configuration.md), and [getting started](01-getting-started.md).

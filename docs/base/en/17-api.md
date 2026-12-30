# JSON API

The base exposes an opt-in JSON API on [API Platform](https://api-platform.com/) 5. Platform entities (`User`, `Role`, `Config`, `EmailTemplate`, `ApiToken`) are not published. A clone exposes a domain entity by adding `#[ApiResource]` and serialization groups.

## Flags and routing

- `AppConfig.enableApi` is independent of `enablePublic`. When it is off, every `api` firewall request returns **404** `application/problem+json` (`ApiAccessSubscriber`).
- Firewall `api` (`^/api`) is **stateless**. Firewall `main` still handles session login and EasyAdmin.
- `POST /api/auth/token` and `/api/docs` are public. Other `^/api` routes require a Bearer token.
- CORS origins come from `CORS_ALLOW_ORIGIN`. Default format is `application/json` (no GraphQL, Hydra, or JSON-LD). Null fields are serialized (`skip_null_values: false`).
- `/api/docs` is available when the API is on. OpenAPI `title` follows `AppConfig.appName`.

## Tokens

`App\Entity\ApiToken` stores `tokenHash` for a `User`. The plaintext secret is shown once (admin flash or mint response). `ApiTokenHandler` rejects revoked, expired, inactive, and unverified accounts. Admin revokes a live token (`crud_apiToken_revoke`); delete is allowed only after revocation. `crud_apiToken` scopes the CRUD to the current user's tokens; `crud_apiToken_allUsers` lists every token.

Mint:

```http
POST /api/auth/token
Content-Type: application/json

{"email":"user@example.com","password":"…","name":"SPA"}
```

Integrations use a service `User` and a token created in the admin CRUD (`crud_apiToken`). Permissions are those of the user's `Role`, not `ROLE_ADMIN`.

## Clone recipe

1. Enable **Enable API** in Config.
2. Create a token in admin or mint one with email/password.
3. Mark the entity and groups. Doctrine `auto_mapping` applies `NotNull`/`Length`; extra CRUD rules (`NotBlank`, ranges, email…) belong on the entity as `#[Assert]`:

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

4. Keep a matching `ProductCrudController` in `Cruds/Project/` so `crud_product*` exists, then run `app:update-permissions`.
5. Call `GET /api/products` with `Authorization: Bearer <token>`.

If an operation has no `security` and no matching `crud_*` id, access is denied. Custom operations need `Permission` extras or an explicit `security` expression. Put clone API controllers, providers, and processors in `src/Controller/Api/Project/`. See [permissions](05-permissions.md) and [configuration](03-configuration.md).

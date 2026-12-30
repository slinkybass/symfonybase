# API JSON

La base expone una API JSON opt-in sobre [API Platform](https://api-platform.com/) 5. Las entidades de plataforma (`User`, `Role`, `Config`, `EmailTemplate`, `ApiToken`) no se publican. Un clon expone una entidad de dominio añadiendo `#[ApiResource]` y grupos de serialización.

## Flags y enrutado

- `AppConfig.enableApi` es independiente de `enablePublic`. Si está apagado, toda petición del firewall `api` responde **404** `application/problem+json` (`ApiAccessSubscriber`).
- El firewall `api` (`^/api`) es **stateless**. El firewall `main` sigue cubriendo el login de sesión y EasyAdmin.
- `POST /api/auth/token` y `/api/docs` son públicos. El resto de `^/api` exige un token Bearer.
- Los orígenes CORS salen de `CORS_ALLOW_ORIGIN`. El formato por defecto es `application/json` (sin GraphQL, Hydra ni JSON-LD). Los campos `null` se serializan (`skip_null_values: false`).
- `/api/docs` está disponible con la API encendida. El `title` de OpenAPI sigue `AppConfig.appName`.

## Tokens

`App\Entity\ApiToken` guarda `tokenHash` de un `User`. El secreto en claro se muestra una sola vez (flash de admin o respuesta del mint). `ApiTokenHandler` rechaza tokens revocados o caducados y cuentas inactivas o no verificadas. En admin se revoca un token vivo (`crud_apiToken_revoke`); borrar solo está permitido tras la revocación. `crud_apiToken` limita el CRUD a los tokens del usuario actual; `crud_apiToken_allUsers` muestra los de todos.

Emisión:

```http
POST /api/auth/token
Content-Type: application/json

{"email":"user@example.com","password":"…","name":"SPA"}
```

Las integraciones usan un `User` de servicio y un token creado en el CRUD de admin (`crud_apiToken`). Los permisos son los del `Role` del usuario, no `ROLE_ADMIN`.

## Receta del clon

1. Activar **Habilitar API** en Configuración.
2. Crear un token en admin o emitirlo con email/contraseña.
3. Marcar la entidad y los grupos. Doctrine `auto_mapping` aplica `NotNull`/`Length`; las reglas extra del CRUD (`NotBlank`, rangos, email…) van en `#[Assert]` de la entidad:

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

4. Mantener un `ProductCrudController` homónimo en `Cruds/Project/` para que existan `crud_product*`, y ejecutar `app:update-permissions`.
5. Llamar `GET /api/products` con `Authorization: Bearer <token>`.

Si una operación no declara `security` y no hay id `crud_*` homónimo, se deniega. Las operaciones custom necesitan extras en `Permission` o un `security` explícito. Los controladores, providers y processors API del clon van en `src/Controller/Api/Project/`. Ver [permisos](05-permissions.md) y [configuración](03-configuration.md).

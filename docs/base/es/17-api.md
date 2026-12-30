# API JSON

La base expone una API JSON opt-in sobre [API Platform](https://api-platform.com/) 5. El cableado de plataforma vive en `src/ApiPlatform/` (ACL CRUD, ids de asociaciones, alcance `User`/`Admin`, singleton `Config`/`Settings`). Un clon publica entidades de dominio con `#[ApiResource]` y grupos; no edita esa carpeta ni las entidades de plataforma.

## Recursos de plataforma

| Recurso | Clave CRUD | Notas |
| --- | --- | --- |
| `GET`/`PATCH /api/config` | `crud_config` | Toggles. Misma fila singleton que Settings. |
| `GET`/`PATCH /api/settings` | `crud_settings` | Marca. Misma fila singleton que Config. |
| `GET /api/users` | `crud_user` | Usuarios no admin. Oculto si `enablePublic` está apagado. Solo lectura. Grupos `user:read`. |
| `GET /api/admins` | `crud_admin` | Administradores. Solo lectura. Grupos `admin:read`. |
| `GET /api/roles` | `crud_role` | Solo lectura. |

`password` no se serializa. `EmailTemplate` y `ApiToken` no son recursos API (admin / `POST /api/auth/token`). Los campos compartidos de `User` usan `user:read` y `admin:read`; un campo de un solo lado usa solo ese grupo. Las asociaciones se serializan como ids.

Las operaciones sin `security` se mapean a `crud_<shortName>` (nombre de clase si se omite). Si faltan los ids `detail`/`edit`, el mapper usa `crud_<entity>`; si no, se deniega. Varios CRUD sobre una entidad usan varios `#[ApiResource(shortName: …)]`.

## Flags y enrutado

- `AppConfig.enableApi` es independiente de `enablePublic`. Si está apagado, toda petición del firewall `api` responde **404** `application/problem+json` (`ApiAccessSubscriber`).
- El firewall `api` (`^/api` salvo `/api/docs`) es **stateless**. `/api/docs` sigue en `main` para que el chrome de sesión oculte Inicio/login a los admin. El firewall `main` sigue cubriendo el login de sesión y EasyAdmin.
- `POST /api/auth/token` y `/api/docs` son públicos. El resto de `^/api` exige un token Bearer.
- Los orígenes CORS salen de `CORS_ALLOW_ORIGIN`. El formato por defecto es `application/json` (sin GraphQL, Hydra ni JSON-LD). Los campos `null` se serializan (`skip_null_values: false`).
- `/api/docs` está disponible con la API encendida. El `title` de OpenAPI es `API` más `AppConfig.appName`. La página extiende `templates/layout/base.html.twig`; Inicio/login aparecen si `enablePublic` está activo y el visitante no es `ROLE_ADMIN`.

## Tokens

`App\Entity\ApiToken` guarda `tokenHash` de un `User`. El secreto en claro se muestra una sola vez (flash de admin o respuesta del mint). `ApiTokenHandler` rechaza tokens revocados o caducados y cuentas inactivas o no verificadas. En admin se revoca un token vivo (`crud_apiToken_revoke`); borrar solo está permitido tras la revocación. `crud_apiToken` limita el CRUD a los tokens del usuario actual; `crud_apiToken_allUsers` muestra los de todos.

Emisión:

```http
POST /api/auth/token
Content-Type: application/json

{"email":"user@example.com","password":"…","name":"SPA"}
```

Las integraciones usan un `User` de servicio y un token creado en el CRUD de admin (`crud_apiToken`) o emitido con `POST /api/auth/token`. Los permisos son los del `Role` del usuario, no `ROLE_ADMIN`.

## Receta del clon

En un clon no se tocan `src/ApiPlatform/`, `User`, `Role`, `Config` ni el factory. El producto va en archivos nuevos para que el merge de la base siga siendo pequeño.

1. Activar **Habilitar API** en Configuración.
2. Crear un token en admin o emitirlo con email/contraseña.
3. Añadir una entidad de dominio y su repositorio como archivos nuevos en `src/Entity/` y `src/Repository/`. No añadir columnas de producto a `User` / `Role` / `Config`; los datos extra cuelgan de una entidad relacionada y se publica ese recurso.
4. Marcar la entidad y los grupos. Doctrine `auto_mapping` aplica `NotNull`/`Length`; las reglas extra del CRUD (`NotBlank`, rangos, email…) van en `#[Assert]` de la entidad:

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

5. Mantener un `ProductCrudController` homónimo en `Cruds/Project/` para que existan `crud_product*`, y ejecutar `app:update-permissions`. El ACL sale solo del `shortName` / nombre de clase.
6. Operaciones custom: `security` en la operación. Los controladores API de producto van en `src/Controller/Api/Project/`; providers, processors y extensiones de query en `src/ApiPlatform/Project/`.
7. Llamar `GET /api/products` con `Authorization: Bearer <token>`.

Ver [permisos](05-permissions.md), [configuración](03-configuration.md) y [primeros pasos](01-getting-started.md).

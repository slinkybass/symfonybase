# Primeros pasos

## Stack

Paquetes de backend y versiones resueltas: consulta `composer.lock` (restricciones en `composer.json`).

Librerías de frontend y puntos de entrada: consulta `importmap.php`.

## Bundles habilitados

`config/bundles.php` habilita, además de los bundles estándar de Symfony:

- `EasyCorp\Bundle\EasyAdminBundle\EasyAdminBundle`
- `Artgris\Bundle\FileManagerBundle\ArtgrisFileManagerBundle`
- `Arkounay\Bundle\UxCollectionBundle\ArkounayUxCollectionBundle`
- `Arkounay\Bundle\UxMediaBundle\ArkounayUxMediaBundle`
- `Knp\Bundle\TimeBundle\KnpTimeBundle`
- `Symfony\UX\Icons\UXIconsBundle`
- `Symfony\UX\Translator\UxTranslatorBundle`
- `SymfonyCasts\Bundle\ResetPassword\SymfonyCastsResetPasswordBundle`
- `SymfonyCasts\Bundle\VerifyEmail\SymfonyCastsVerifyEmailBundle`
- `ApiPlatform\Symfony\Bundle\ApiPlatformBundle`
- `Nelmio\CorsBundle\NelmioCorsBundle`

## Entorno

Los valores por defecto residen en `.env` (sobreescribibles con `.env.local`):

| Variable                  | Propósito                                                                            |
| ------------------------- | ------------------------------------------------------------------------------------ |
| `APP_ENV`                 | `dev` / `prod` / `test`                                                              |
| `APP_SECRET`              | Secreto de la aplicación Symfony                                                     |
| `DATABASE_URL`            | Conexión DBAL de Doctrine (MySQL/MariaDB/Postgres/SQLite)                            |
| `MAILER_DSN`              | DSN de transporte de Symfony Mailer (por defecto: `null://null`)                     |
| `MESSENGER_TRANSPORT_DSN` | Transporte asíncrono por defecto (Doctrine)                                          |
| `REQUIRED_SCHEME`         | Esquema requerido por el control de acceso de `security.yaml` (`http`/`https`)       |
| `LOCALES`                 | Lista permitida separada por barras, p. ej. `es\|en` (ver [i18n](15-i18n.md))        |
| `DEFAULT_URI`             | Usado para la generación de URLs en comandos CLI                                     |
| `APP_SHARE_DIR`           | Ruta del sistema de archivos usada como carpeta compartida (`var/share` por defecto) |
| `CORS_ALLOW_ORIGIN`       | Regex de orígenes CORS permitidos para `^/api`                                       |

## Instalación e inicialización

```bash
composer install
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
php bin/console app:create-users
```

`app:create-users` es idempotente: crea los roles `Superadmin / Admin / User` y las cuentas por defecto `superadmin@superadmin.com` (`superadmin`) y `admin@admin.com` (`admin`) si no existen. **Cambia las contraseñas generadas en cualquier entorno que no sea trivial.** Ver [console](16-console.md).

El panel de administración está en `/admin/{_locale}` (`DashboardController`); la portada pública en `/` (`PublicController`). El login está en `/login` (`AuthController`).

## Clonar la base (producto vs plataforma)

Al construir una app sobre un clon (y traer actualizaciones de la base por merge):

- Escribe el producto bajo islas **`project`**: `assets/js/project/`, `assets/css/project/`, `templates/project/`, `translations/project/messages.*.yaml` (mismo dominio `messages`; p. ej. `entities.*` de dominio), CRUDs en `src/Controller/Admin/Cruds/Project/` (`App\Controller\Admin\Cruds\Project`), controladores API en `src/Controller/Api/Project/`, providers/processors/extensiones en `src/ApiPlatform/Project/`, docs de producto en `docs/project/`, y notas de agente de producto en `AGENTS.project.md` / `.cursor/rules/project.mdc`. Añade entidades, repos y filtros de dominio como archivos nuevos junto a los de plataforma. No cambies el `src/ApiPlatform/` de plataforma ni `User`/`Role`/`Config`. Ver [API JSON](17-api.md).
- Trata el resto de la plataforma como de solo lectura salvo goma deliberada: `README.md` de raíz (cara del producto), `AGENTS.md` / `CLAUDE.md` finos de raíz, `DashboardController` (menú), home pública, `.env*`.
- Overview del starter: [`docs/base/`](../README.es.md). Docs técnicas: `docs/base/en/` / `docs/base/es/`. Guía de agente de plataforma: `AGENTS.base.md` / `.cursor/rules/base.mdc`. No pongas docs ni reglas de IA de producto ahí.
- Añade entidades/repos de dominio como archivos nuevos; evita reformatear ficheros de plataforma en la rama de producto.
- El `VERSION` de raíz es el recuento de commits de la base; el clon lo hereda al mergear y no debe editarlo. Compáralo con el repo de la base para saber si toca actualizar.

Detalle de ownership: rules del repo (`.cursor/rules/base.mdc`) y [assets](13-assets.md).

## Entidad de demo opcional

`docs/Demo/` incluye una entidad de ejemplo, un CRUD controller y un tipo de formulario. Actívalos con:

```bash
php bin/console app:demo
```

El comando intercambia archivos entre `docs/Demo/*.phps` y `src/`, luego ejecuta `doctrine:schema:update --force` y `app:update-permissions`.

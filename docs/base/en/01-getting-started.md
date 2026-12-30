# Getting started

## Stack

Backend packages and their resolved versions: see `composer.lock` (constraints in `composer.json`).

Frontend libraries and entry points: see `importmap.php`.

## Bundles enabled

`config/bundles.php` enables, on top of stock Symfony bundles:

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

## Environment

Defaults live in `.env` (overridable with `.env.local`):

| Variable                  | Purpose                                                                 |
| ------------------------- | ----------------------------------------------------------------------- |
| `APP_ENV`                 | `dev` / `prod` / `test`                                                 |
| `APP_SECRET`              | Symfony app secret                                                      |
| `DATABASE_URL`            | Doctrine DBAL connection (MySQL/MariaDB/Postgres/SQLite)                |
| `MAILER_DSN`              | Symfony Mailer transport DSN (default: `null://null`)                   |
| `MESSENGER_TRANSPORT_DSN` | Default async transport (Doctrine)                                      |
| `REQUIRED_SCHEME`         | Required scheme used by `security.yaml` access control (`http`/`https`) |
| `LOCALES`                 | Pipe-separated allow-list, e.g. `es\|en` (see [i18n](15-i18n.md))       |
| `DEFAULT_URI`             | Used for URL generation in CLI commands                                 |
| `APP_SHARE_DIR`           | Filesystem path used as share folder (`var/share` by default)           |
| `CORS_ALLOW_ORIGIN`       | Regex of allowed CORS origins for `^/api`                               |

## Install and bootstrap

```bash
composer install
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
php bin/console app:create-users
```

`app:create-users` is idempotent: it seeds `Superadmin / Admin / User` roles and creates default `superadmin@superadmin.com` (`superadmin`) and `admin@admin.com` (`admin`) accounts when missing. **Replace the seeded passwords for any non-trivial environment.** See [console](16-console.md).

The dashboard lives at `/admin/{_locale}` (`DashboardController`); the public home is `/` (`PublicController`). Login is at `/login` (`AuthController`).

## Cloning the base (product vs platform)

When building an app on a clone (and merging base updates):

- Put product work under **`project` islands**: `assets/js/project/`, `assets/css/project/`, `templates/project/`, `translations/project/messages.*.yaml` (same `messages` domain; e.g. domain `entities.*`), CRUDs in `src/Controller/Admin/Cruds/Project/` (`App\Controller\Admin\Cruds\Project`), API controllers in `src/Controller/Api/Project/`, providers/processors/extensions in `src/ApiPlatform/Project/`, product docs in `docs/project/`, and product agent notes in `AGENTS.project.md` / `.cursor/rules/project.mdc`. Add domain entities, repos, and filters as new files next to the platform ones. Leave platform `src/ApiPlatform/` and `User`/`Role`/`Config` unchanged. See [JSON API](17-api.md).
- Treat the rest of the platform as read-only except deliberate glue: root `README.md` (product face), thin root `AGENTS.md` / `CLAUDE.md`, `DashboardController` (menu), public home, `.env*`.
- Starter overview: [`docs/base/`](../README.md). Technical platform docs: `docs/base/en/` / `docs/base/es/`. Platform agent guide: `AGENTS.base.md` / `.cursor/rules/base.mdc`. Do not put product docs or product AI rules under those paths.
- Add domain entities/repos as new files; avoid reformatting platform files on the product branch.
- Root `VERSION` is the base commit count; clones inherit it on merge and must not edit it. Compare it with the base repo to see if an update is due.

Ownership detail: repo rules (`.cursor/rules/base.mdc`) and [assets](13-assets.md).

## Optional demo entity

`docs/Demo/` ships a sample entity, CRUD controller and form type. Toggle them with:

```bash
php bin/console app:demo
```

The command swaps files between `docs/Demo/*.phps` and `src/`, then runs `doctrine:schema:update --force` and `app:update-permissions`.

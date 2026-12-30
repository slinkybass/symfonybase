# AGENTS.base.md

Platform agent guide for **Symfony Base** (Symfony 8 + EasyAdmin 5 +
Doctrine ORM + Twig + Security). Check `composer.json` / `composer.lock` and
`symfony.lock` for exact versions and which Flex recipes ran.

Detailed platform rules (architecture, permissions, Config, JS layout, clone
`project` islands, docs/AI ownership) live in `.cursor/rules/base.mdc`.
Human docs: platform under `docs/base/` (overview + `en/`/`es/`); product under
`docs/project/`. Prefer those over guessing.

On a **clone**, put product work under `**/project/**` or `**/Project/**`
(assets JS/CSS, templates, `translations/project/messages.*.yaml`,
`Controller/Admin/Cruds/Project/`, `Controller/Api/Project/`,
`ApiPlatform/Project/`, `docs/project/`, `AGENTS.project.md`,
`.cursor/rules/project.mdc`). Add domain entities, repos, and filters as
new files next to the platform ones. Leave platform paths alone (including
`src/ApiPlatform/` except `Project/`, and `User`/`Role`/`Config`)
except deliberate glue (root `README.md`, thin root
`AGENTS.md` / `CLAUDE.md`, `DashboardController`, public home, `.env*`).
Root `VERSION` is the base commit count; clones inherit it on merge and must not edit it.

## Stack already present — do not re-ask

Do **not** ask whether to use Doctrine, Twig, or SecurityBundle. They are in use.

Default assumptions unless the task says otherwise:

- Persistence: Doctrine ORM (`App\Entity`, `AbstractRepository` + `FilterInterface`)
- UI: server-rendered Twig; admin via EasyAdmin (`App\Controller\Admin\…`)
- Auth: Security form login + SymfonyCasts verify/reset; app permissions via
  `Permission` / `PermissionVoter` / `RolePermissions`
- JSON API: API Platform 5, `#[ApiResource]` + groups, Bearer `ApiToken`,
  gated by `enableApi`. Platform entities are published (`Config` as `/api/config` and `/api/settings`; `User` as `/api/users` and `/api/admins`, GET-only with `Role`; `EmailTemplate` and `ApiToken` are not resources). Clones publish new domain entities; follow `docs/base/en/17-api.md`.

If a task is ambiguous about a *new* surface (JSON API vs Twig page), prefer
the existing Twig/EasyAdmin patterns unless the request is clearly the JSON API.

## Adding features: Flex, not hand-wiring

Install new capabilities with `composer require <package>` and let the Flex
recipe register the bundle and generate its config. Don't hand-edit
`config/bundles.php` or hand-write a bundle's base config. Don't skip a good-fit
Symfony component just because it isn't installed yet.

## Conventions

Project language is **English** (code, comments, PHPDoc, agent rules, `docs/base/en/`).
`docs/base/es/` is the Spanish docs mirror. Runtime UI default locale is **`es`**;
English translation catalogues also ship.

Follow https://symfony.com/doc/current/best_practices.html (match the Symfony
version in `composer.json`):

- PHP attributes for framework metadata: `#[Route]`, `#[IsGranted]`,
  `#[Assert\…]`, `#[AsCommand]`, `#[AsEventListener]`, `#[AsMessageHandler]`,
  `#[AsAlias]` / `#[AsTaggedItem]` / `#[Autoconfigure]`. No YAML/XML routing.
- Autowiring / autoconfiguration first; `#[Autowire]` / `#[Target]` when a type
  hint is not enough. YAML service definitions are last resort.
- Controllers stay thin; reuse `FormGenerator` / `FieldGenerator` /
  `AbstractCrudController` instead of inventing parallel APIs.
- Prefer Symfony components (Form, Validator, Mailer, Messenger, Lock, …) over
  hand-rolled infrastructure.

Easy to get wrong:

- Constructor property promotion; `readonly` on DTOs. Don't mark a service
  `readonly` if it may become `lazy: true` (lazy proxies can't extend readonly
  classes). Request-scoped memoization may require dropping class-level
  `readonly` (see `RolePermissions`).
- Schema changes via migrations only — never `doctrine:schema:update` or
  hand-written SQL in normal workflow.
- New permissions: register in `Permission.php`, add CRUD under
  `Controller/Admin/Cruds/` (product: `Cruds/Project/`), run `app:update-permissions`.

## Everyday workflow

- Local stack is often **DDEV** (`ddev exec php bin/console …`,
  `ddev exec php bin/phpunit`). Otherwise `symfony console` / `bin/console`.
- On failure: `var/log/dev.log` and `/_profiler` before changing code.
- Maker commands: pass all arguments up front with `--no-interaction` when
  supported; makers that need a TTY hang non-interactive agents — hand-write
  instead.
- `.env` holds committed defaults only. Secrets in `.env.local` or
  `bin/console secrets:set`, read via `%env(...)%`.

## Testing

PHPUnit is set up under `tests/` (`WebTestCase` / `KernelTestCase`, helpers in
`tests/Support/`). Run `php bin/phpunit` (or via DDEV). A feature isn't done
until a test exercises it the way a caller would.

CI: `.github/workflows/ci.yml` runs PHPUnit, PHP CS Fixer (`--dry-run`),
Prettier (`npx prettier@… --check` on `assets/**/*.{js,css}`), PHPStan, and
`lint:container` / `lint:twig` / `lint:yaml`.

## Code style

`friendsofphp/php-cs-fixer` with `@Symfony` and `yoda_style: false`
(`.php-cs-fixer.dist.php`). Run `vendor/bin/php-cs-fixer fix`.

JS/CSS: Prettier (`.prettierrc.json`) via the IDE; CI pins the version with
`npx prettier@… --check` (no `package.json` / Asset Mapper owns runtime deps).

Static analysis: PHPStan level 5 (`phpstan.dist.neon`). Run
`composer phpstan` (or `vendor/bin/phpstan analyse`). CI warms the
dev container XML first so the Symfony extension can resolve services.

## Discover, don't guess

Framework APIs change; prefer the project over memory:

- `bin/console about`, `debug:router`, `debug:container`, `debug:autowiring`,
  `debug:config`, `config:dump-reference`
- `lint:container`, `lint:twig templates/`, `lint:yaml config translations`
- Installed sources under `vendor/`
- Docs: https://symfony.com/doc/current/ (version matching `composer.json`)
- Docs: platform `docs/base/` · product `docs/project/`

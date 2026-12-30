# Templates layout

```
templates/
├── admin/                       # Admin pages rendered by AdminController / DashboardController
│   ├── home.html.twig
│   └── media.html.twig
├── auth/                        # Public auth flow templates
│   ├── register.html.twig
│   ├── reset_password_request.html.twig
│   └── reset_password.html.twig
├── components/                  # Live components (Twig templates)
│   ├── Media.html.twig
│   ├── Role.html.twig
│   ├── User.html.twig
│   └── UserAvatar.html.twig
├── field/                       # Custom EasyAdmin / form field templates
│   ├── age.html.twig
│   ├── dateAgo.html.twig
│   ├── dateMultiple.html.twig
│   ├── datetimeMultiple.html.twig
│   ├── file.html.twig
│   ├── media.html.twig
│   ├── role.html.twig
│   ├── roleIndexSelf.html.twig
│   ├── user.html.twig
│   ├── userAvatar.html.twig
│   └── userIndexSelf.html.twig
├── layout/                      # Front chrome (Tabler, branding, theme, navbar)
│   ├── base.html.twig
│   ├── _navbar.html.twig
│   ├── _footer.html.twig
│   ├── _flash_messages.html.twig
│   └── _cookie_banner.html.twig
├── mails/                       # Email HTML chrome (content in DB)
│   ├── base.html.twig
│   └── db_body.html.twig
├── privacy/                     # /privacy and /cookies pages
│   ├── cookies.html.twig
│   └── privacy.html.twig
├── public/                      # Public site (typical clone glue: home)
│   ├── home.html.twig
│   └── profile/
├── project/                     # Product views when cloning (empty in the starter)
└── bundles/                     # Bundle overrides
    ├── EasyAdminBundle/         # Layout, menu, flash messages, login, CRUD pages, fields, components
    ├── ArtgrisFileManagerBundle/
    └── ArkounayUxMediaBundle/
```

**Ownership:** platform = `bundles/`, `auth/`, `field/`, …; product = `templates/project/`; usual glue = `public/` (and menu via `DashboardController`).

## Highlights

- `templates/bundles/EasyAdminBundle/layout.html.twig` overrides the EA layout. It pulls `appConfig` (logo, color, favicon, name, timezone) and computes the Tabler primary color CSS variables from `appConfig.appColor` ([twig](11-twig.md)).
- `templates/bundles/EasyAdminBundle/menu.html.twig` and `flash_messages.html.twig` keep the EasyAdmin chrome but adapted to Tabler.
- `templates/bundles/EasyAdminBundle/page/login.html.twig` is the template rendered by `AuthController::login`.
- `templates/bundles/EasyAdminBundle/crud/` overrides `index`, `detail`, `new`, `edit`, `filters`, `paginator`, and the form theme. The `crud/field/` subfolder contains overrides for individual field types.
- `templates/bundles/EasyAdminBundle/components/` overrides `ActionMenu`, `Button`, and `Icon` Live Components used by EasyAdmin.
- `templates/bundles/EasyAdminBundle/label/empty.html.twig` is a blank label used by some custom field templates.
- `templates/bundles/ArtgrisFileManagerBundle/` and `templates/bundles/ArkounayUxMediaBundle/` adapt the file manager and the UX Media widget to the same look-and-feel.
- `templates/mails/base.html.twig` + `db_body.html.twig` always wrap `EmailTemplate` content (optional layout + body). See [email](14-email.md).
- `templates/admin/media.html.twig` is rendered by `AdminController::media` (`#[AdminRoute('/media')]`) and embeds the Artgris file manager.

## Field templates

The custom field renderers under `templates/field/` are referenced explicitly from PHP field wrappers via `setTemplatePath('field/foo.html.twig')`. Examples:

| File                                                               | Set by                                             |
| ------------------------------------------------------------------ | -------------------------------------------------- |
| `field/role.html.twig`                                             | `FieldGenerator::role()` / `UserField`             |
| `field/userAvatar.html.twig`                                       | `FieldGenerator::userAvatar()`                     |
| `field/user.html.twig`                                             | `App\Field\UserField`                              |
| `field/userIndexSelf.html.twig`, `field/roleIndexSelf.html.twig`   | `User`/`Role` CRUD controllers (own-row rendering) |
| `field/media.html.twig`                                            | `MediaField`, `SignatureField`                     |
| `field/dateMultiple.html.twig`, `field/datetimeMultiple.html.twig` | `DateMultipleField`, `DateTimeMultipleField`       |
| `field/age.html.twig`, `field/dateAgo.html.twig`                   | Custom field renderers used in CRUD listings       |

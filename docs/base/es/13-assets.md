# Assets de frontend

La base utiliza **Symfony Asset Mapper** junto con los bridges de **Stimulus** y **Turbo**. No hay Webpack/Encore ni empaquetado con Node.

## Configuración

`config/packages/asset_mapper.yaml`:

```yaml
framework:
    asset_mapper:
        paths:
            - assets/
        missing_import_mode: strict # warn in prod
```

`importmap.php` (en la raíz del proyecto) declara todas las dependencias JS/CSS y los puntos de entrada consumidos por Twig — consúltalo antes de añadir una dependencia.

## Estructura de carpetas

```
assets/
├── controllers/                    # Controladores Stimulus
│   └── csrf_protection_controller.js
├── controllers.json                # Activación de controladores de bundle (UxCollection, UxMedia, Turbo)
├── stimulus_bootstrap.js           # Auto-import de Stimulus / bootstrap de @symfony/stimulus-bundle
├── translator.js                   # Entrada ux-translator expuesta como `trans`
├── images/                         # Logo y favicon por defecto
├── vendor/                         # Descargas de terceros gestionadas por AssetMapper
├── css/
│   ├── app.css                     # Barrel del entrypoint app (base + project)
│   ├── admin.css                   # Barrel del entrypoint admin (base + project)
│   ├── public.css                  # Barrel del entrypoint public (project)
│   ├── base/                       # CSS de plataforma (tema, utils, fixes, vendors, admin)
│   │   ├── theme.css
│   │   ├── color-scheme.css
│   │   ├── utils.css
│   │   ├── fixes.css
│   │   ├── admin.css
│   │   └── vendors/                # Overrides Tabler / plugins (tomselect, tinymce, …)
│   └── project/                    # CSS del producto al clonar (vacío en el starter)
│       ├── app.css
│       ├── admin.css
│       └── public.css
└── js/
    ├── app.js                      # Entrypoint registrado como `app`
    ├── admin.js                    # Entrypoint registrado como `admin`
    ├── public.js                   # Entrypoint registrado como `public`
    ├── shell/                      # Lógica DOM de los entrypoints (objetos App / Admin / Public)
    │   ├── app.js
    │   ├── admin.js
    │   └── public.js
    ├── base/                       # Features de la plataforma (no JS de producto)
    │   ├── artgris-manager.js
    │   ├── color-scheme.js
    │   ├── contact-link.js
    │   └── settings-form.js
    ├── fields/                     # Plugins de campo EasyAdmin
    │   ├── form-type-*.js          # Entrypoints por campo (importmap + App\Field\*)
    │   ├── helpers/                # Helpers generales de formulario (no form-type-*)
    │   │   ├── autocomplete.js
    │   │   └── hierarchy-fields.js
    │   ├── i18n/                   # Packs de UI propios (huecos del vendor, p. ej. tinymce.es / spectrum.es)
    │   └── lib/                    # Infra compartida de los form-type-*
    └── project/                    # JS del producto al clonar (importado por los entrypoints)
        ├── app.js
        ├── admin.js
        └── public.js
```

**Ownership:** plataforma = `js/shell|base|fields` + `css/base`; producto = `js/project` + `css/project` (y/o Stimulus en `assets/controllers/`). Misma idea fuera de assets: `templates/project/`, `translations/project/messages.*.yaml` (ver [getting-started](01-getting-started.md#clonar-la-base-producto-vs-plataforma) e [i18n](15-i18n.md)).

## Puntos de entrada

`importmap.php` declara los siguientes puntos de entrada visibles al usuario (`entrypoint => true`):

| Nombre de entrada | Ruta                                 | Utilizado por                                                                  |
| ----------------- | ------------------------------------ | ------------------------------------------------------------------------------ |
| `app`             | `assets/js/app.js`                   | Todas las páginas (admin + público). Añade `App` a `window`.                   |
| `admin`           | `assets/js/admin.js`                 | Páginas de administración (cargado en `DashboardController::configureAssets`). |
| `public`          | `assets/js/public.js`                | Páginas del sitio público.                                                     |
| `color-scheme`    | `assets/js/base/color-scheme.js`     | Importado por `app.js` (gestor de esquema claro/oscuro).                       |
| `artgris-manager` | `assets/js/base/artgris-manager.js`  | Cargado por el override del file manager Artgris.                              |
| `settings-form`   | `assets/js/base/settings-form.js`    | Cargado por `SettingsCrudController::configureAssets`.                         |
| `form-type-*`     | `assets/js/fields/form-type-*.js`    | Adjuntado automáticamente por el wrapper `App\Field\*` correspondiente.        |

Las entradas de campos siguen la convención de EasyAdmin: cada plugin llama a `FieldTrait::enableMappedPlugin()`, que carga `Asset::new('form-type-password')->onlyOnForms()`, de modo que el bundle inyecta el script únicamente en las pantallas que renderizan el campo.

## Capas de JavaScript

La estructura refleja lo que hacen `assets/js/app.js`, `assets/js/admin.js` y `assets/js/public.js`:

- Los puntos de entrada (`app/admin/public.js`) son ligeros: importan librerías de terceros y CSS global, y ejecutan los métodos de configuración de `App` / `Admin` / `Public` dentro de `DOMContentLoaded`. Exponen el objeto de página en `window` para que las plantillas de EasyAdmin puedan invocarlos.
- Los módulos en `assets/js/shell/` contienen la lógica DOM del entrypoint (exports con nombre como `App.createAutoCompleteFields`, `Admin.createSearchHighlight`).
- Las features de plataforma en `assets/js/base/` se registran como entradas propias en el importmap cuando deben cargarse desde Twig/CRUD (`artgris-manager`, `settings-form`) o como parte del shell global (`color-scheme`). `contact-link.js` lo importa el entrypoint `admin` para los desplegables compactos de contact-link.
- Los plugins `form-type-*` en `assets/js/fields/` siguen el patrón `data-<plugin>-field` y se registran desde `App\Field\*`. Los helpers generales viven en `fields/helpers/` (p. ej. autocomplete, hierarchy-fields) y se importan desde el entrypoint `app`, no vía importmap por campo.
- El JS de producto del clon va en `assets/js/project/{app,admin,public}.js` (stubs vacíos en el starter, importados por los entrypoints homónimos).

## Controladores Stimulus

`assets/controllers.json` activa o desactiva los controladores Stimulus incluidos en los bundles (Arkounay UX Collection / Media, Symfony UX Turbo). El único controlador personalizado es `assets/controllers/csrf_protection_controller.js`; `assets/stimulus_bootstrap.js` lo registra a través de `@symfony/stimulus-bundle`.

## CSS

Misma idea de capas que el JS:

- Los barrels `assets/css/app.css`, `admin.css` y `public.css` solo hacen `@import` de plataforma + producto; los cargan los entrypoints JS homónimos.
- `assets/css/base/` es CSS de plataforma (tema Jost/Tabler, color-scheme, utils, fixes de UI, overrides de vendors, estilos EasyAdmin).
- `assets/css/project/` es CSS de producto al clonar (`app` / `admin` / `public`; vacíos en el starter).

EasyAdmin carga `app` y `admin` mediante `DashboardController::configureAssets()`; el sitio público carga `app` y `public` desde `templates/public/layout/`.

## Añadir un nuevo plugin de campo

1. Crea el módulo JS en `assets/js/fields/form-type-foo.js`.
2. Registra la entrada en `importmap.php` (`'form-type-foo' => [...]`).
3. Desde el wrapper `App\Field\Foo` correspondiente (o su trait de plugin), regístrala con `enableMappedPlugin('form-type-foo', 'data-foo-field', true)`.
4. Usa el atributo HTML `data-foo-field` para delimitar el bootstrap del DOM.

# Email

La base envía correo transaccional con **Symfony Mailer**. El contenido vive en **BD** (`EmailTemplate`), editable en EasyAdmin. Los defaults se crean con un comando de bootstrap.

## Transporte

`config/packages/mailer.yaml` → `MAILER_DSN` (por defecto `null://null`).

`App\Service\MailService` es el único punto de envío (From desde `AppConfig`, redirect de destinatarios fuera de prod).

## Composer

`App\Email\EmailComposer` carga la plantilla por `code` + locale (con fallback a `kernel.default_locale`), interpola `{{ placeholders }}` y envía vía `MailService`. `send()` devuelve `false` si falta la plantilla o falla el transporte.

Siempre se envuelve en `templates/mails/db_body.html.twig` (chrome sobre `base.html.twig`). Si hay layout, `getFullContent()` mete layout+body (`{{ content }}`) dentro; si no, solo el body. El editor TinyMCE del admin carga el mismo chrome (`mails/editor_chrome.html.twig`) como región no editable y solo persiste el body.

```php
$this->emailComposer->send(EmailCode::VERIFY_EMAIL, [$email], [
    'url' => $url,
    'expiresIn' => $expiresIn,
]);
```

Códigos y variables: `App\Email\EmailCode` (`VARIABLES`).

## Bootstrap

```bash
php bin/console app:create-email-templates
```

Idempotente: crea `verify_email` y `reset_password` desde `email.<code>.subject` / `email.<code>.body` si aún no existen.

## Entidad / admin

`App\Entity\EmailTemplate` (`email_template`): `code`+`locale` únicos, `subject`/`body`, layout opcional (`isLayout` + `{{ content }}`). En admin, las plantillas de email (no layouts) no permiten NEW/DELETE: el catálogo lo crea el seed; el detail muestra el HTML fusionado. Los features se apagan en Config (`enableRegister`, `enableResetPassword`), no en la plantilla.

## Añadir un email en una app hija

1. Constante + entrada en `EmailCode::VARIABLES`.
2. Claves `email.<code>.subject` y `email.<code>.body` en traducciones (defaults del seed).
3. Extender / ejecutar `app:create-email-templates`.
4. `EmailComposer::send($code, $to, $context)`.

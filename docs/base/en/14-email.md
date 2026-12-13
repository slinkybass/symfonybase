# Email

The base sends transactional mail with **Symfony Mailer**. Content lives in the **database** (`EmailTemplate`), editable in EasyAdmin. Defaults are created with a bootstrap command.

## Transport

`config/packages/mailer.yaml` → `MAILER_DSN` (defaults to `null://null`).

`App\Service\MailService` is the sole delivery entry point (From from `AppConfig`, recipient redirect outside prod).

## Composer

`App\Email\EmailComposer` loads the template by `code` + locale (falling back to `kernel.default_locale`), interpolates `{{ placeholders }}`, and sends via `MailService`. `send()` returns `false` if the template is missing or transport fails.

Always wrapped in `templates/mails/db_body.html.twig` (chrome over `base.html.twig`). If a layout is set, `getFullContent()` puts layout+body (`{{ content }}`) inside; otherwise just the body. The admin TinyMCE editor loads the same chrome (`mails/editor_chrome.html.twig`) as a non-editable region and persists only the body.

```php
$this->emailComposer->send(EmailCode::VERIFY_EMAIL, [$email], [
    'url' => $url,
    'expiresIn' => $expiresIn,
]);
```

Codes and variables: `App\Email\EmailCode` (`VARIABLES`).

## Bootstrap

```bash
php bin/console app:create-email-templates
```

Idempotent: creates `verify_email` and `reset_password` from `email.<code>.subject` / `email.<code>.body` when missing.

## Entity / admin

`App\Entity\EmailTemplate` (`email_template`): unique `code`+`locale`, `subject`/`body`, optional layout (`isLayout` + `{{ content }}`). In admin, non-layout emails disallow NEW/DELETE (seed owns the catalog); detail shows merged HTML. Features are toggled in Config (`enableRegister`, `enableResetPassword`), not on the template.

## Adding an email in a product app

1. Constant + entry in `EmailCode::VARIABLES`.
2. `email.<code>.subject` and `email.<code>.body` translation keys (seed defaults).
3. Extend / run `app:create-email-templates`.
4. `EmailComposer::send($code, $to, $context)`.

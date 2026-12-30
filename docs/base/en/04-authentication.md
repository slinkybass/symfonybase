# Authentication

Authentication is built on stock Symfony Security plus SymfonyCasts **reset-password** and **verify-email** bundles, wired together by `App\Controller\AuthController` (`src/Controller/AuthController.php`).

## Security configuration

`config/packages/security.yaml`:

- Password hashers: `auto` for `PasswordAuthenticatedUserInterface` (cost reduced in `when@test`).
- Provider: `app_user_provider` based on `App\Entity\User.email`.
- Firewall `api` (`^/api` except `/api/docs`, stateless) authenticates `Authorization: Bearer` via `ApiTokenHandler`. `/api/docs` uses `main` so the HTML chrome sees the session. Firewall `main` with `lazy: true`, `form_login` (`login_path` / `check_path` both `login`, `enable_csrf: true`), `login_throttling` (5 attempts / 1 minute), `logout` on `/logout` (`enable_csrf: true`), `remember_me`, and `switch_user: { role: ROLE_ADMIN }` for impersonation.
- JSON token mint and `enableApi`: [JSON API](17-api.md).
- `access_control` (all with `%env(REQUIRED_SCHEME)%`):
    - `^/api/auth/token` is public; other `^/api` routes require authentication.
    - `^/admin`, `^/file-manager`, `^/ux-media` require `ROLE_ADMIN`.
    - `^/` requires the channel only.

`User` implements `UserInterface` + `PasswordAuthenticatedUserInterface`. Roles returned by `User::getRoles()` come from the linked `Role` (always includes `ROLE_ADMIN` when `Role.isAdmin = true`). Sessions never store the real password hash: `User::__serialize()` substitutes it with a CRC32C of the hash and drops `plainPassword` (Symfony 8 dropped `eraseCredentials()`).

## Routes (public)

| Route name                    | Path                           | Method                                     |
| ----------------------------- | ------------------------------ | ------------------------------------------ |
| `login`                       | `/login`                       | `AuthController::login`                    |
| `register`                    | `/register`                    | `AuthController::register`                 |
| `verify`                      | `/verify`                      | `AuthController::verify`                   |
| `reset_password_request`      | `/reset-password-request`      | `AuthController::resetPasswordRequest`     |
| `reset_password_request_sent` | `/reset-password-request/sent` | `AuthController::resetPasswordRequestSent` |
| `reset_password`              | `/reset-password/{token}`      | `AuthController::resetPassword`            |

Route visibility (gated by `AppConfig` flags) is enforced by the [AccessSubscriber](06-http-subscribers.md#accesssubscriber).

## Login

`/login` renders the EasyAdmin login page (`@EasyAdmin/page/login.html.twig`) with these tweaks:

- `username_label` is the translated `entities.user.fields.email`.
- `target_path` is the public home (`home`).
- `forgot_password_enabled` follows `appConfig.enableResetPassword`.

After interactive login, [`UserLoginSubscriber`](06-http-subscribers.md#userloginsubscriber) rejects inactive or unverified users with `DisabledException`.

## Registration

`AuthController::register` (`src/Controller/AuthController.php`):

1. Builds `RegistrationForm` (`src/Form/RegistrationForm.php`) on a fresh `User`. The form pulls fields through `App\Form\FormGenerator` and includes a repeated unmapped `plainPassword` plus an unmapped `acceptTerms` switch.
2. On submit, looks up the default role using `AppConfig::roleDefaultRegisterId`. If missing or no longer present, a flash `app.auth.registerMissingDefaultRole` is added and the user is redirected to `register`.
3. Persists the new user with the hashed password, `verified = false`, and the resolved role.
4. Calls `sendVerifyEmail()` which signs a verification URL through `VerifyEmailHelperInterface` and sends it with `App\Email\EmailComposer` (`verify_email`).

The registration link in the login page is conditional on `appConfig.enableRegister`.

## Email verification

`/verify?id=<userId>&...signed-url-payload...`:

- Loads the user by `?id`.
- Validates the signature with `VerifyEmailHelperInterface`.
- Sets `verified = true`, persists, flashes `app.auth.verifyDone` and redirects to `login`.

`InteractiveLogin` rejects unverified accounts (see [UserLoginSubscriber](06-http-subscribers.md#userloginsubscriber)).

## Reset password

`SymfonyCastsResetPasswordBundle` is wired through `App\Repository\ResetPasswordRequestRepository` (configured in `config/packages/reset_password.yaml`) and `App\Entity\ResetPasswordRequest` (uses `ResetPasswordRequestTrait`).

The flow in `AuthController`:

1. `resetPasswordRequest` — collects email through `ResetPasswordRequestForm`, looks the user up via `UserRepository::filterOne([new EmailFilter(...)])`, then always calls `sendResetPasswordRequestEmail()`. Missing, inactive, and unverified accounts are treated as “no user” so the response never leaks existence or status.
2. `sendResetPasswordRequestEmail` — only for an eligible user: generates a reset token, sends with `EmailComposer` (`reset_password`), and stores the token object in the session. Helper/send failures are swallowed. Always redirects to `reset_password_request_sent` (anti-enumeration).
3. `resetPasswordRequestSent` — shows `app.auth.resetPasswordRequestSent` whether or not a token was stored, then redirects to `login`.
4. `resetPassword/{token}` — validates the token, builds `ChangePasswordForm`, hashes the new password, removes the request, and redirects to `login` with a success flash.

## Profile

`ProfileController` (`/profile`) is the signed-in account on the public site. An administrator is redirected to `admin` (their record stays in EasyAdmin). Without a session, to `login`.

Email verification stays registration-only: changing the email on the profile is a normal field save, same as in the admin User CRUD. The public-profile avatar field is shown only when `enableProfileAvatar` is on (off by default); admins can still set avatars in the User CRUD. Closing the account sets `active = false` instead of deleting the row, because `ResetPasswordRequest` has no cascade delete and `InactiveUserSubscriber` already kicks inactive accounts out. Password change and account closure are unavailable while impersonating.

## Related services

- `App\Repository\UserRepository` implements `PasswordUpgraderInterface` so Symfony can rehash passwords transparently.
- `App\Email\EmailComposer` + `App\Service\MailService` handle delivery — see [email](14-email.md).
- `App\EventSubscriber\InactiveUserSubscriber` keeps deactivated users out of the application even between login and logout — see [http-subscribers](06-http-subscribers.md).

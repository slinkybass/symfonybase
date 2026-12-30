# Autenticación

La autenticación se construye sobre el componente de seguridad estándar de Symfony junto con los bundles **reset-password** y **verify-email** de SymfonyCasts, integrados por `App\Controller\AuthController` (`src/Controller/AuthController.php`).

## Configuración de seguridad

`config/packages/security.yaml`:

- Hashers de contraseña: `auto` para `PasswordAuthenticatedUserInterface` (coste reducido en `when@test`).
- Proveedor: `app_user_provider` basado en `App\Entity\User.email`.
- Firewall `api` (`^/api` salvo `/api/docs`, stateless) autentica `Authorization: Bearer` mediante `ApiTokenHandler`. `/api/docs` usa `main` para que el chrome HTML vea la sesión. Firewall `main` con `lazy: true`, `form_login` (`login_path` / `check_path` ambos en `login`, `enable_csrf: true`), `login_throttling` (5 intentos / 1 minuto), `logout` en `/logout` (`enable_csrf: true`), `remember_me` y `switch_user: { role: ROLE_ADMIN }` para suplantación de identidad.
- Emisión de token JSON y `enableApi`: [API JSON](17-api.md).
- `access_control` (todos con `%env(REQUIRED_SCHEME)%`):
    - `^/api/auth/token` es público; el resto de `^/api` exige autenticación.
    - `^/admin`, `^/file-manager`, `^/ux-media` requieren `ROLE_ADMIN`.
    - `^/` solo exige el canal.

`User` implementa `UserInterface` + `PasswordAuthenticatedUserInterface`. Los roles devueltos por `User::getRoles()` provienen del `Role` vinculado (siempre incluye `ROLE_ADMIN` cuando `Role.isAdmin = true`). Las sesiones nunca almacenan el hash real de la contraseña: `User::__serialize()` lo sustituye por un CRC32C del hash y omite `plainPassword` (Symfony 8 eliminó `eraseCredentials()`).

## Rutas (públicas)

| Nombre de ruta                | Ruta                           | Método                                     |
| ----------------------------- | ------------------------------ | ------------------------------------------ |
| `login`                       | `/login`                       | `AuthController::login`                    |
| `register`                    | `/register`                    | `AuthController::register`                 |
| `verify`                      | `/verify`                      | `AuthController::verify`                   |
| `reset_password_request`      | `/reset-password-request`      | `AuthController::resetPasswordRequest`     |
| `reset_password_request_sent` | `/reset-password-request/sent` | `AuthController::resetPasswordRequestSent` |
| `reset_password`              | `/reset-password/{token}`      | `AuthController::resetPassword`            |

La visibilidad de las rutas (controlada por los flags de `AppConfig`) la gestiona el [AccessSubscriber](06-http-subscribers.md#accesssubscriber).

## Login

`/login` renderiza la página de login de EasyAdmin (`@EasyAdmin/page/login.html.twig`) con estos ajustes:

- `username_label` es el texto traducido de `entities.user.fields.email`.
- `target_path` apunta a la portada pública (`home`).
- `forgot_password_enabled` sigue el valor de `appConfig.enableResetPassword`.

Tras el login interactivo, el [`UserLoginSubscriber`](06-http-subscribers.md#userloginsubscriber) rechaza a los usuarios inactivos o no verificados con una `DisabledException`.

## Registro

`AuthController::register` (`src/Controller/AuthController.php`):

1. Construye `RegistrationForm` (`src/Form/RegistrationForm.php`) sobre un `User` nuevo. El formulario obtiene los campos a través de `App\Form\FormGenerator` e incluye un `plainPassword` repetido no mapeado y un switch `acceptTerms` también no mapeado.
2. Al enviar, busca el rol por defecto usando `AppConfig::roleDefaultRegisterId`. Si no existe o ya no está disponible, se añade un flash `app.auth.registerMissingDefaultRole` y se redirige a `register`.
3. Persiste el nuevo usuario con la contraseña hasheada, `verified = false` y el rol resuelto.
4. Llama a `sendVerifyEmail()`, que firma una URL de verificación mediante `VerifyEmailHelperInterface` y la envía con `App\Email\EmailComposer` (`verify_email`).

El enlace de registro en la página de login es condicional según `appConfig.enableRegister`.

## Verificación de email

`/verify?id=<userId>&...signed-url-payload...`:

- Carga el usuario por `?id`.
- Valida la firma con `VerifyEmailHelperInterface`.
- Establece `verified = true`, persiste, añade el flash `app.auth.verifyDone` y redirige a `login`.

El login interactivo rechaza las cuentas no verificadas (ver [UserLoginSubscriber](06-http-subscribers.md#userloginsubscriber)).

## Recuperación de contraseña

`SymfonyCastsResetPasswordBundle` se conecta a través de `App\Repository\ResetPasswordRequestRepository` (configurado en `config/packages/reset_password.yaml`) y `App\Entity\ResetPasswordRequest` (usa `ResetPasswordRequestTrait`).

El flujo en `AuthController`:

1. `resetPasswordRequest` — recoge el email mediante `ResetPasswordRequestForm`, busca el usuario con `UserRepository::filterOne([new EmailFilter(...)])` y siempre llama a `sendResetPasswordRequestEmail()`. Cuentas inexistentes, inactivas o no verificadas se tratan como “sin usuario” para no filtrar existencia ni estado.
2. `sendResetPasswordRequestEmail` — solo si el usuario es elegible: genera el token, lo envía con `EmailComposer` (`reset_password`) y lo guarda en sesión. Los fallos del helper/envío se silencian. Siempre redirige a `reset_password_request_sent` (anti-enumeración).
3. `resetPasswordRequestSent` — muestra `app.auth.resetPasswordRequestSent` haya o no token en sesión, y redirige a `login`.
4. `resetPassword/{token}` — valida el token, construye `ChangePasswordForm`, hashea la nueva contraseña, elimina la solicitud y redirige a `login` con un flash de éxito.

## Perfil

`ProfileController` (`/profile`) es la cuenta del usuario en la zona pública. Un administrador se redirige a `admin` (su ficha sigue en EasyAdmin). Sin sesión, a `login`.

La verificación de email queda solo en el registro: cambiar el email en el perfil es un guardado normal de campo, igual que en el CRUD de User del admin. El avatar en el perfil público solo aparece si `enableProfileAvatar` está activo (por defecto no); en admin el avatar del User CRUD sigue disponible. Borrar la cuenta pone `active = false` en lugar de eliminar la fila, porque `ResetPasswordRequest` no tiene borrado en cascada e `InactiveUserSubscriber` ya expulsa las cuentas inactivas. Cambiar la contraseña o borrar la cuenta no está disponible mientras se suplanta.

## Servicios relacionados

- `App\Repository\UserRepository` implementa `PasswordUpgraderInterface` para que Symfony pueda rehaschear contraseñas de forma transparente.
- `App\Email\EmailComposer` + `App\Service\MailService` se encargan del correo — ver [email](14-email.md).
- `App\EventSubscriber\InactiveUserSubscriber` mantiene a los usuarios desactivados fuera de la aplicación incluso entre el login y el logout — ver [http-subscribers](06-http-subscribers.md).

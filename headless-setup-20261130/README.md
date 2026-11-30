# Manual Canvas Headless setup without recipes

Verified on 2026-11-30 with Drupal core 11.4.14, `drupal/canvas` 1.13.0,
`drupal/custom_elements` 3.5.0, `drupal/simple_oauth` 6.1.5,
`@drupal-canvas/create` 1.9.2, `@drupal-canvas/cli` 0.28.0 and Next.js 16.2.12.
These are the tested versions, not minimum requirements. `create` clones the
current Next.js template, so pinning it does not pin the template.

## Before you start

- **Node:** `>=22.19.0 <23 || >=24.5.0`, as required by the Headless SDK and CLI
  packages. Node 23 is not supported. The test used Node 24.
- **Two project roots.** Each command below says which one it runs in:
  - **Drupal root** (`drupal-manual/`): contains `web/`, `vendor/` and `keys/`.
    Run `composer` and `vendor/bin/drush` here.
  - **Frontend root** (`headless-manual/`): the Next.js app. Run `npm` and
    `npx canvas` here.
- **Terminals:** one for the Drupal web server, one for `npm run dev`, and one
  for everything else.
- The examples use Drupal at `http://127.0.0.1:8081` and the frontend at
  `http://localhost:3000`. Substitute your own.

## Basic headless setup

### 1. Drupal

```sh
composer create-project drupal/recommended-project:^11.3 drupal-manual
cd drupal-manual
composer require 'drupal/canvas:^1.13' 'drupal/custom_elements:^3.5' 'drupal/simple_oauth:^6.1' drush/drush
```

Serve the site with any web server. For local development, PHP's built-in server
works. Run it in its own terminal, in the Drupal root:

```sh
PHP_CLI_SERVER_WORKERS=8 php -S 0.0.0.0:8081 -t web web/.ht.router.php
```

Install Drupal with the web installer at `/core/install.php`, using the
**Standard** profile. Then, in the Drupal root:

```sh
vendor/bin/drush pm:install canvas canvas_headless -y
```

The install also creates a public OAuth consumer, `canvas_headless` ("Canvas
Headless preview"), for the editor preview. Leave it as it is.

### 2. Simple OAuth keys

Preview assertions are signed with the Simple OAuth keypair. In the Drupal root,
generate it outside the docroot (`web/`):

```sh
mkdir -p keys
openssl genrsa -out keys/private.key 2048
openssl rsa -in keys/private.key -pubout -out keys/public.key
chmod 600 keys/*.key
```

The user that runs PHP must be able to read the keys. With `chmod 600`, that
means it must own them, as in the test. At `/admin/config/people/simple_oauth`,
enter the **absolute** paths in **Public Key** and **Private Key**, then save.
Use a separate keypair for each environment.

### 3. Permissions

- **First sync:** the user who opens the editor needs both
  `administer canvas headless frontends` and `access canvas headless preview`.
  The test used the admin account.
- **Editors:** grant `access canvas headless preview`, `create canvas_page`,
  `edit canvas_page`, `publish auto-saves` and `access content`, but not
  `administer canvas headless frontends`. With this role, the editor opened with
  the frontend preview, without the **Headless frontends** item and without a
  sync. Publishing as this role was not tested.
- Without `access canvas headless preview`, the editor silently falls back to
  Drupal's own preview.

### 4. Frontend

In the directory that contains the Drupal root (not inside it):

```sh
npx -y @drupal-canvas/create@1.9.2 headless-manual --template nextjs --site-url http://127.0.0.1:8081 --agents none
```

This installs dependencies and writes `CANVAS_SITE_URL="http://127.0.0.1:8081"`
to `.env`. The basic setup needs only that variable.

Start `npm run dev` in its own terminal, in the frontend root. Check it from
another terminal:

```sh
curl -i http://localhost:3000/api/canvas/components
```

Expect `401` with `"error":"missing_assertion"`. The response's
`content-security-policy: frame-ancestors` includes the `CANVAS_SITE_URL`
origin, so open Drupal in the browser at that same origin.

### 5. Register, sync, edit, publish

1. In Canvas, open **Headless frontends** in the left rail. The window must be
   at least 1024 px wide. Choose **Add frontend**, enter
   `http://localhost:3000`, and wait for **Ready**. Registering does not sync
   components.
2. As a user with both first-sync permissions, go to **Pages → New → New page**.
   The editor shows "Draft session active" and syncs the frontend's components.
3. From **Library**, insert **Hero** and edit a text prop. Next.js renders the
   preview.
4. **Review** the change and **Publish**.
5. Check the public page: `curl http://localhost:3000/page/1`.

Over plain HTTP, use a Chromium-based browser on `localhost`. Firefox needs
HTTPS.

## Optional: enable the Canvas CLI

These steps set up `canvas login` (Authorization Code with PKCE, as your own
Drupal user) and `canvas push`. The headless preview doesn't need them.

### 1. Enable `canvas_oauth`

In the Drupal root, not the frontend root:

```sh
vendor/bin/drush pm:install canvas_oauth -y
```

This creates the `canvas:*` scopes. In 1.13.0 they already allow the
Authorization Code grant, but check each scope you use.

### 2. Create the CLI consumer

Create a separate consumer at `/admin/config/services/consumer/add`. Don't reuse
`canvas_headless`.

| Field                       | Value                                                                                                                           |
| --------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Client ID                   | `canvas-cli`                                                                                                                    |
| Secret                      | none                                                                                                                            |
| Grant types                 | Authorization Code, Refresh Token                                                                                               |
| Authorization code scopes   | `canvas:js_component`, `canvas:asset_library`, `canvas:media:image:create`, `canvas:media:document:create`, `canvas:media:view` |
| Use PKCE?                   | on                                                                                                                              |
| Is Confidential?            | off                                                                                                                             |
| Is this consumer 3rd party? | on (shows the consent screen)                                                                                                   |
| Remember previous approval  | on                                                                                                                              |
| Automatic authorization     | off                                                                                                                             |
| Redirect URIs               | `http://localhost:4444/callback`                                                                                                |
| User                        | none                                                                                                                            |

These five scopes are the `canvas login` defaults, and push worked with them.

### 3. Log in and push

In the frontend root:

```sh
npx canvas login --site-url http://127.0.0.1:8081 --client-id canvas-cli
npx canvas push
```

- **`--client-id` is required.** The tested site had no OAuth discovery
  endpoints.
- **Localhost callback:** the CLI receives the redirect at
  `http://localhost:4444/callback`, so finish the login in a browser on the same
  machine. If no browser opens, open the URL the CLI prints. With `--port <n>`,
  register `http://localhost:<n>/callback`.
- **Same site URL:** tokens are stored per exact `--site-url` (trailing slashes
  ignored). `http://127.0.0.1:8081` and `http://localhost:8081` are different
  sites. Use the value of `CANVAS_SITE_URL`.
- `canvas push` sends component metadata and the global CSS. Expired access
  tokens are refreshed automatically.

**Logging out of Drupal revokes the CLI's tokens.** Simple OAuth revokes all of
the user's tokens on logout, including the CLI's access and refresh tokens. The
next push fails with "Please check your client ID and secret". Run
`canvas login` again.

## Note: reverse proxies

If Drupal or the frontend is served through a reverse proxy or a non-localhost
dev host:

- Configure Drupal's `reverse_proxy` settings so its absolute URLs use the
  public origin.
- Add the frontend's public dev host with
  `withCanvas({ allowedDevOrigins: [...] })` in `next.config.ts`.
- Don't let the proxy add its own CORS headers. Duplicate
  `Access-Control-Allow-Origin` headers make the frontend show **Setup needed**.

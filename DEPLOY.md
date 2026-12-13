# Deployment

## Branch model

- `prod` is the production branch. Everything on `prod` is live at <https://gawhype.freedev.app>.
- One branch per change, created from `prod`:
  - `feat/<name>` for features
  - `fix/<name>` for bug fixes
  - `chore/<name>` for config/tooling
- Open a Pull Request into `prod`. CI must pass. Merging deploys automatically.

## CI (`ci.yml`)

Runs on every Pull Request and every push to `prod`:

- `composer validate`
- `php -l` on every `.php` file (except `vendor/`)
- fails if `.env` is tracked by git

## CD (`deploy.yml`)

Runs on every push to `prod` (or manually via **Actions → Deploy to production → Run workflow**):

- uploads the repository to `/htdocs/` over FTP
- `dangerous-clean-slate: false`, so it never deletes remote files
- never uploads `.env`, `.git`, `.github`, `_diag*`, or `*.sql`

## One-time GitHub setup

1. Repository → **Settings → Secrets and variables → Actions → New repository secret**:
   - `FTP_SERVER` = `ftpupload.net`
   - `FTP_USERNAME` = your InfinityFree FTP username
   - `FTP_PASSWORD` = your InfinityFree FTP password
2. Repository → **Settings → Branches → Add branch protection rule** for `prod`:
   - require the `PHP lint & Composer validation` check to pass
3. Repository → **Settings → General → Default branch** → switch to `prod` (optional, once `main` is retired).

## Server-only files

`.env` lives only in `/htdocs/.env` on InfinityFree and is never committed or uploaded by CI. Update it through the control panel/FTP when credentials change.

`ADMIN_EMAILS` in `.env` is a comma-separated list of Firebase account emails allowed into `/admin/dashboard.php`. Set it on the production server as well; leaving it empty disables admin access for everyone.

## Server logs

Open `/server/log` directly. In a subdirectory installation such as XAMPP, open `/gawhype/server/log`. The route requires Apache's rewrite module. The older `/server_log` shortcut redirects to the new address.

The sign-in page uses `SERVER_LOG_USERNAME` and `SERVER_LOG_PASSWORD` from the server's `.env` file. Serve the viewer over HTTPS on production.

If the sign-in page returns HTTP 503, check that the domain’s `htdocs/.env` file exists alongside `index.php` and that both sign-in settings are present and nonempty. The file is excluded from GitHub deployments and must be updated in the hosting file manager or over FTP.

Set `APP_ERROR_LOG=true` to capture GAWHYPE's PHP requests and diagnostics in `config/gawhype-error.log`. Request entries include the HTTP status, method, path, and duration. Entries carry the server date and time. Apache blocks direct requests to the file. Use `false` to disable capture or set an absolute path outside the web root with a directory writable by PHP. File rotation is managed on the server.

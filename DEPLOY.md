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

Open `/server_log` or choose **Server logs** in the admin sidebar. In a subdirectory installation such as XAMPP, open `/gawhype/server_log`. The shortcut requires Apache's rewrite module. The viewer is also available at `admin/server_log.php`.

The browser prompts for separate server-log credentials. Set `SERVER_LOG_USERNAME` and `SERVER_LOG_PASSWORD_HASH` in the server's `.env` file. Use a PHP `password_hash` value for the password and serve the viewer over HTTPS on production.

GAWHYPE sends PHP errors and application messages to `config/gawhype-error.log` after its configuration loads. Apache blocks direct requests to the file. If PHP cannot write to the default location, set `APP_ERROR_LOG` to an absolute path outside the web root with a directory writable by PHP. File rotation is managed on the server.

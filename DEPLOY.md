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

For an FTP deployment, apply pending SQL files from `database/migrations/` in version order before uploading PHP that depends on them. The browser-based table setup page checks the initial tables only.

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

Sign in through `/admin/login.php` before opening `/server/log`. In a subdirectory installation such as XAMPP, open `/gawhype/server/log`. The route requires Apache's rewrite module. The older `/server_log` shortcut redirects to the new address.

The sign-in page uses `SERVER_LOG_USERNAME` and `SERVER_LOG_PASSWORD` from the server's `.env` file. Serve the viewer over HTTPS on production.

If the sign-in page returns HTTP 503, check that the domain’s `htdocs/.env` file exists alongside `index.php` and that both sign-in settings are present and nonempty. The file is excluded from GitHub deployments and must be updated in the hosting file manager or over FTP.

Set `APP_ERROR_LOG=true` to capture GAWHYPE's PHP requests and diagnostics in `config/gawhype-error.log`. Request entries include the HTTP status, method, path, and duration. Entries carry the server date and time. Apache blocks direct requests to the file. Use `false` to disable capture or set an absolute path outside the web root with a directory writable by PHP. File rotation is managed on the server.

## Coolify on AWS

Create a Coolify project named **GAWHYPE** and add the Git repository as a **Docker Compose** application. Use the deployment branch, base directory `/`, and Compose location `/compose.yaml`. Set the domain on the `web` service, which listens on port 80 inside the stack. Use an HTTPS domain for sign-in.

Set `FIREBASE_API_KEY` and optionally `ADMIN_EMAILS` in the resource's runtime environment. Coolify generates `SERVICE_PASSWORD_64_GAWHYPEDB`, `SERVICE_PASSWORD_64_GAWHYPEROOT`, and `SERVICE_PASSWORD_GAWHYPELOG`. The last value is the password for the default `admin` sign-in at `/server/log`. Set `SERVER_LOG_USERNAME` to use a different username.

MySQL initializes `gawype_db` using `database_schema.sql` when its data volume is created. The web service waits for MySQL and connects over the private Compose network. The stack stores database data and application logs in named volumes. Import an existing database backup if the new site needs production users, videos, or application settings.

## Automatic database migrations

Every Coolify deployment using the repository's Dockerfile or Docker Compose starts by running `php scripts/migrate.php` before Apache. The first run creates missing initial tables in the database configured by `DB_NAME`. Create the database itself in Coolify when using standalone MySQL.

Add later changes under `database/migrations/` using a timestamp and a short name, for example `20261214103000_add_video_duration.sql`. Commit the file to the deployment branch and redeploy. The runner applies pending files in order and tracks completed versions and file checksums in `schema_migrations`. The app's database user needs permission for the statements in the migration, such as `CREATE` and `ALTER`.

Read **Runtime Logs** for the migration result. Apache waits for migrations to finish. If a file fails after making changes, the next startup reports the unfinished version. Inspect the changes already made and complete or restore them before updating its migration record and redeploying. Use a backup before deploying changes that affect existing data.

The optional `/admin/migrations.php` page requires an administrator session and `APP_MIGRATION_KEY`. It shows the original required tables. Automatic migrations run without a migration key.

For a local XAMPP installation, create the database named in `DB_NAME`, then run `php scripts/migrate.php` from the project directory. The Publications and Knowledge Collection pages and their dashboard counts need both catalog migrations.

## Local Firebase testing

Set `APP_ENV=local` or `APP_ENV=test` and `FIREBASE_AUTH_EMULATOR_HOST=127.0.0.1:9099` to use a running Firebase Authentication Emulator. Use a separate local database and set `ADMIN_EMAILS` to the verified emulator administrator email when testing the admin flow. Leave the emulator setting empty for live Firebase.

# Database migrations

Add one SQL file per change. Use a sortable UTC timestamp and a short description, for example `20261214103000_add_video_duration.sql`.

Write SQL for the configured MySQL database. Use `CREATE TABLE IF NOT EXISTS` for a new table and `ALTER TABLE` to update an existing one. Keep an applied file unchanged and put each follow-up change in a new file.

GAWHYPE creates its initial tables from the root `database_schema.sql` on first startup. Use this directory for later schema changes. Keep data exports and personal records outside this directory.

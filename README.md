# Directory Management System (Cloudflare D1 + Render)

A PHP 8.2 Directory Management System migrated from MySQL to **Cloudflare D1** (serverless SQLite via REST API) and containerized for deployment on **Render**.

## Project Structure

- `Directory Management System/Directory Management System/dms/` — Web application root (public search + `/admin` panel)
- `Directory Management System/Directory Management System/dms/admin/include/dbconnection.php` — Cloudflare D1 REST API adapter (`D1Connection`, `dms_query`, `dms_fetch_array`, `dms_num_rows`)
- `Directory Management System/Directory Management System/Sql File/dmsdb-d1.sql` — Cloudflare D1 (SQLite) schema and seed data
- `Dockerfile` — PHP 8.2 + Apache container configured for Render's dynamic `$PORT`
- `render.yaml` — Render Blueprint configuration

## Environment Variables

Set these in Render (**Environment -> Environment Variables**) or in a local `.env` file (see `.env.example`):

| Variable | Description |
| --- | --- |
| `CLOUDFLARE_ACCOUNT_ID` | Cloudflare Account ID |
| `CLOUDFLARE_D1_DATABASE_ID` | Cloudflare D1 Database UUID |
| `CLOUDFLARE_D1_DATABASE_NAME` | D1 database name (`directory-management-system`) |
| `CLOUDFLARE_API_TOKEN` | Cloudflare API token with **D1 Edit** permission |

## Deploy on Render

1. Push this repository to GitHub.
2. In the [Render Dashboard](https://dashboard.render.com/), click **New +** -> **Blueprint** (or **Web Service** -> **Docker**), and select this repository.
3. Enter your `CLOUDFLARE_API_TOKEN` when prompted (and verify `CLOUDFLARE_ACCOUNT_ID` and `CLOUDFLARE_D1_DATABASE_ID`).
4. Deploy! Health check endpoint: `/health.php`.

## Default Admin Credentials

- **URL:** `/admin/`
- **Username:** `admin`
- **Password:** `admin` *(change after first login)*

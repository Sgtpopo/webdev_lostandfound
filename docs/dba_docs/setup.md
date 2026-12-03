# Local setup

Follow the root [README](../../README.md) for the installation walkthrough; this page adds implementation notes and troubleshooting.

## Requirements

- Git
- PHP 8.0 or later
- PostgreSQL
- PHP extensions: `pdo_pgsql`, `pgsql`, `curl`, `fileinfo`, and `session`
- A PostgreSQL client such as pgAdmin or psql
- A browser; Postman or another HTTP client is useful for API checks
- Python 3 only if you are developing the semantic matching placeholder

TextBee and EmailJS credentials are optional for local browsing and database-backed workflows. They are required for actual provider notifications.

Check the PHP CLI installation:

~~~bash
php -v
php --ini
php -m
~~~

Make sure the required extensions are enabled in the active CLI `php.ini`.

## Clone and initialize

~~~bash
git clone https://github.com/grp05-dba/grp05_lostandfound.git
cd grp05_lostandfound
~~~

Create the database `grp05_lostandfounddb`, then run the SQL files in this order:

1. `sql/grp05_lostandfounddb_script.sql` creates the sixteen tables and indexes.
2. `sql/grp05_lostandfounddb_necessary_data_script.sql` inserts categories, locations, and the first Super Administrator.
3. `sql/grp05_lostandfounddb_role_creation_sample_script.sql` creates the public and admin roles. Replace both placeholder passwords before running it as a PostgreSQL administrator.
4. `sql/grp05_lostandfounddb_demo_data_script.sql` optionally loads demonstration records.

The schema is a fresh development initializer, not a migration from the older eight-table schema. See [schema.md](../schema.md) for a field-level summary. Use a disposable database for demonstrations and testing.

The required-data script bootstraps this administrator:

- Name: `Super Administrator`
- Password: `ChangeMe123!`

Log in and change the password after setup. The demo script loads students with password `Demo123!`. Demo match scores are illustrative and are not produced by the semantic matcher.

## Configure .env

Copy `.env.example` to `.env` in the repository root. The application reads it with PHP `parse_ini_file()`, so use INI-style key/value lines.

~~~bash
cp .env.example .env
~~~

Set the PostgreSQL host, port, and database name, then configure the two application database roles:

| Variables | Sample role | Used by |
| --- | --- | --- |
| `DB_PUBLIC_USER`, `DB_PUBLIC_PASSWORD` | `lostandfound_public` | Public API |
| `DB_USER`, `DB_PASSWORD` | `lostandfound_app` | Admin API |

Use the same passwords entered in the role-creation SQL script. Do not use PostgreSQL's built-in `postgres` superuser for application connections.

TextBee and EmailJS settings are optional. You can leave provider credentials as placeholders in `.env`, or set them through the admin settings page after logging in. Database settings take precedence over `.env` values.

The semantic matching service is optional and intentionally incomplete. To enable the PHP client, set:

~~~ini
SEMANTIC_SERVICE_URL=http://localhost:8100
~~~

Leave it unset to use the rule-based matching fallback. The placeholder service does not implement scoring yet.

Never commit `.env`, provider keys, real passwords, uploaded personal data, or database dumps. Keep the `storage/` folder out of the web document root and make it writable by the PHP process.

## Start both interfaces locally

Open two terminals in the repository root. The public and admin interfaces are separate PHP server instances in the same project folder.

Terminal 1, public interface and API:

~~~bash
php -S 127.0.0.1:8000 -t public
~~~

Open `http://127.0.0.1:8000/app.html`.

Terminal 2, admin interface and API:

~~~bash
php -S 127.0.0.1:8001 -t admin
~~~

Open `http://127.0.0.1:8001/app.html`.

Keep both terminals running while testing. Stop each server with Ctrl+C. These commands bind to localhost and are suitable for local development.

The two ports share the same PHP session storage for `127.0.0.1`, but the session keys are namespaced. A student login and an admin login can coexist. If a session behaves unexpectedly after switching ports, clear the browser cookies for the host or use a private window.

## Optional: semantic service placeholder

The Python skeleton is in `semantic_service/`:

~~~bash
python3 semantic_service/main.py
~~~

It listens on port 8100 and exposes `GET /health`. `POST /score` returns HTTP 501 until the matching logic is implemented. See `semantic_service/README.md` for the request and response contract. Do not present this service as complete.

## Quick checks

Check the public API:

~~~bash
curl http://127.0.0.1:8000/api/public/items
curl http://127.0.0.1:8000/api/public/categories
curl http://127.0.0.1:8000/api/public/locations
~~~

Check the admin API before login, which should return HTTP 401:

~~~bash
curl -i http://127.0.0.1:8001/api/admin/dashboard
~~~

Log in to the admin API and keep the session cookie:

~~~bash
curl -i -c /tmp/pupspot-admin.cookies \
  -H 'Content-Type: application/json' \
  -d '{"name":"Super Administrator","password":"ChangeMe123!"}' \
  http://127.0.0.1:8001/api/admin/auth/login

curl -b /tmp/pupspot-admin.cookies \
  http://127.0.0.1:8001/api/admin/dashboard
~~~

## Intended deployment

In the intended deployment, the public API runs on Server A with the restricted public role. The admin API runs on Server B with the admin application role and is restricted to the campus private network or equivalent network controls.

Administrative authentication is implemented, but the admin server should still not be exposed to the public internet. The project does not implement CSRF tokens, rate limiting, password reset, email verification, or multi-factor authentication.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| `php` is not recognized | Install PHP or add its executable directory to `PATH` |
| `could not find driver` | Enable `pdo_pgsql` in the active PHP CLI configuration |
| PostgreSQL connection error | Confirm PostgreSQL is running and check `DB_HOST`, `DB_PORT`, `DB_NAME`, role names, and passwords |
| Missing table or relation | Run the new schema script against the database named in `.env`; older schemas are incompatible |
| Categories or locations do not appear | Run the necessary-data script after the schema |
| Cannot log in as administrator | Use the bootstrap credentials, then change the password after login |
| Student registration fails | Provide a unique student number, one valid ID image, and a contact method matching the preference |
| Public route returns 401 | The route requires a student session; log in first |
| Admin route returns 401 or 403 | Log in as an administrator; some routes require `super_admin` |
| Images fail to upload | Check PHP upload limits, the JPEG/PNG/WebP rule, the 5 MB limit, and write permission on `storage/` |
| Image URL returns 404 | Check both the image row and the corresponding file under `storage/` |
| Lost-report or claim image returns 404 | Confirm the signed-in student owns the report or claim |
| Notifications fail | Verify TextBee or EmailJS settings from the admin page or `.env` |
| Semantic score is not used | The placeholder returns HTTP 501; verify `SEMANTIC_SERVICE_URL` after implementing it |

A successful page load or health response does not verify every workflow, notification delivery, or production security control.

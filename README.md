# Aster Grievance Portal

A small PHP web app for a fictional university grievance office. Students file
complaints; the grievance office returns, acknowledges and dockets them into
cases.

## Requirements

- PHP 8.5 with the `sqlsrv` and `pdo_sqlsrv` extensions
- A SQL Server instance you can create a database and login on

## Setup

### 1. Create the database

Run this once as an admin (in `sqlcmd` or SSMS), with a password of your
choice:

```sql
CREATE DATABASE aster_demo;
GO
CREATE LOGIN aster_demo WITH PASSWORD = '<your-password>', CHECK_POLICY = OFF;
GO
USE aster_demo;
GO
CREATE USER aster_demo FOR LOGIN aster_demo;
GO
ALTER ROLE db_owner ADD MEMBER aster_demo;
GO
```

To remove it later: `DROP DATABASE aster_demo; DROP LOGIN aster_demo;`

### 2. Set the password

```sh
export DEMO_DB_PASS='<your-password>'
```

`run.sh` defaults everything else. Override any of these if needed:

| Variable | Default |
|---|---|
| `DEMO_DB_HOST` | `localhost` (also accepts `host,port` or `host\instance`) |
| `DEMO_DB_NAME` | `aster_demo` |
| `DEMO_DB_USER` | `aster_demo` |
| `DEMO_PASSWORD` | `DemoOnly!ChangeMe` (the app sign-in password) |

If you run `bin/db.php` or the PHP server directly instead of through
`run.sh`, you need to export all four `DEMO_DB_*` variables yourself.

### 3. Run it

```sh
./run.sh --reset   # first time: sets up the database and seed data, then starts the server
./run.sh           # after that
```

Open http://127.0.0.1:8088 and sign in with one of:

| Email | Role |
|---|---|
| `student@aster.example` | Student (Jordan Lee) |
| `officer@aster.example` | Grievance office (Riley Chen) |

Both use the password `DemoOnly!ChangeMe` unless you set `DEMO_PASSWORD`.

Other options:

- `./run.sh --check` — confirm which database you're connected to
- `./run.sh --verify` — run the self-checks, then start the server

You can also call `php bin/db.php` with `--check`, `--apply`, `--seed` or
`--verify` directly.

## Project layout

```
bin/db.php            setup and verification script
sql/                  database setup and seed data
public/index.php      front controller (routes via ?r=...)
public/assets/        stylesheet and a small confirmation script
src/                  database access, auth, pages, actions and helpers
run.sh                launcher
```

## Demo walkthrough

1. Sign in as the student. There's one acknowledged report already.
2. Submit a new report with a supporting document. Open it to see the audit
   trail.
3. Sign in as the officer and open the reports list.
4. Return the new report as *Incomplete complaint*.
5. As the student, correct and resubmit. The reference number stays the same
   and the old signed complaint is marked superseded.
6. As the officer, acknowledge it.
7. Docket it. A case opens and the report is linked to it.
8. On the case's Activities tab, record a hearing, then correct it. The
   original and its replacement show side by side.
9. The Handbook page (`?r=handbook`) is static reference content.

`--verify` adds a report and a case each time it runs, so run
`./run.sh --reset` before presenting.

## Safety

- The app and `bin/db.php` only read settings from environment variables.
- Both refuse to connect to system databases or any database ending in
  `_production`.
- No real credentials are stored in the repo.

## Not included

This is a demo, not a production system. There's no real file upload (only
the file name and size are stored), no CSRF protection, no password reset, no
rate limiting, no notifications, no automated tests and no Docker setup. The
server only listens on `127.0.0.1`.

Aster University and everyone in the seed data are fictional.

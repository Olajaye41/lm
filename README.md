# Mane LMS - Production-Ready Learning Delivery Platform

A production-ready, standalone **Course Management & Learning Delivery System** extracted from and compliant with Moodle's core architecture. Built with **PHP 8.3**, supporting **PostgreSQL**, **MySQL**, and **SQLite**, with zero framework lock-in.

## Bulk quiz question import

In Admin → Activities, create or edit a Quiz and expand **Bulk import questions**.
Download the CSV or JSON template, select your file, and choose **Validate and preview**.
Review the questions and marked answers, then **Add questions to quiz** and **Save** the activity.
Imports append to existing questions; discarding a preview makes no changes.

CSV requires `question,option_1,option_2,...,correct_answer` in that order, with 2–10 option columns.
`correct_answer` is the option number starting at 1. Leave unused trailing options empty.
Quoted commas, doubled quotes, multiline fields, and UTF-8 BOMs are supported.
JSON uses an array of `{"q":"Question","opts":["Yes","No"],"a":0}` objects; `a` starts at 0.
Files must be UTF-8 and at most 1 MB; the resulting quiz can contain at most 500 questions.
Blank questions/options, duplicate options, and invalid answer references are rejected.
The server validates both previews and saved quiz questions. Preview requests require administrator access and CSRF validation and do not store uploaded files.

## Public course share links

Administrators can enable a private, unguessable share link from a course's edit dialog. Anyone with that link can view the course without signing in, while the normal course URLs remain authenticated. The link can be copied, rotated, or disabled at any time; rotating or disabling it invalidates previous copies immediately.

Guest visitors can view eligible course content but do not create completion, grade, quiz, SCORM, or H5P tracking records. Existing date restrictions still apply, while account-dependent cohort, profile, completion, and grade restrictions remain unavailable to guests. LTI activities continue to require sign-in because they need a verified learner identity.

## Registration account synchronization

The registration synchronizer imports accounts for the configured external course. Email addresses become login usernames, existing accounts are left unchanged, and new passwords are stored using PHP's password hashing API.

Set `COURSE_REGISTRATIONS_API_TOKEN` in the process environment, then run:

```bash
php cli/sync_course_registrations.php
```

---

## Production Architecture & Features

### 1. Multi-Driver Database & Configuration Layer
* **Multi-Driver PDO Abstraction ([`src/Database.php`](file:///Users/danson-g/Documents/LM/src/Database.php)):** Supports PostgreSQL (`pgsql`), MySQL (`mysql`), and SQLite (`sqlite`) with automatic schema migration, persistent connection pooling, and live `Database::ping()` health diagnostics.
* **Environment Configuration ([`src/Config.php`](file:///Users/danson-g/Documents/LM/src/Config.php)):** Loads configuration from `.env` files with process environment variable overrides (`APP_ENV`, `DB_CONNECTION`, `DB_HOST`, `LOG_PATH`, etc.).

### 2. Logging, Exception Handling & Security Middleware
* **Structured Logging ([`src/Logger.php`](file:///Users/danson-g/Documents/LM/src/Logger.php)):** Log levels (`INFO`, `WARNING`, `ERROR`) written to `storage/logs/app.log` and `stderr` for container runtime monitoring.
* **Production Error Handler ([`src/ErrorHandler.php`](file:///Users/danson-g/Documents/LM/src/ErrorHandler.php)):** Captures unhandled exceptions and fatal errors. In production, masks sensitive database credentials and returns a clean 500 error page with a unique Incident ID.
* **Security Headers ([`SecurityHeadersMiddleware.php`](file:///Users/danson-g/Documents/LM/src/Middleware/SecurityHeadersMiddleware.php)):** Enforces `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `X-XSS-Protection`, and `Content-Security-Policy`.

### 3. Production Health Probes & Monitoring
* **Liveness & Readiness Endpoint:** `GET /health` and `GET /api/health`
  * Checks database latency, storage write permissions, memory usage, and returns `200 OK` (or `503 Service Unavailable` if degraded).

### 4. Background Task Scheduler & CLI Tools
* **Production Cron Runner ([`cli/cron.php`](file:///Users/danson-g/Documents/LM/cli/cron.php)):** Audits date-based availability gates, cleans up expired sessions, rotates log files exceeding 10MB, and verifies standards telemetry.
* **CLI Migration Utility ([`cli/migrate.php`](file:///Users/danson-g/Documents/LM/cli/migrate.php)):** Database migration script for CI/CD deployment pipelines.

### 5. Containerization (Production Docker Stack)
* **[`Dockerfile`](file:///Users/danson-g/Documents/LM/Dockerfile):** Production-grade PHP 8.3-FPM Alpine container with OPcache (`opcache.validate_timestamps=0`), `pdo_pgsql`, `pdo_mysql`, `pdo_sqlite`, `intl`, `zip`, running unprivileged as `www-data`.
* **[`docker-compose.yml`](file:///Users/danson-g/Documents/LM/docker-compose.yml):** Orchestrates:
  * **Nginx 1.25** reverse proxy (Gzip, static asset caching, security headers)
  * **PHP 8.3-FPM** application server
  * **PostgreSQL 16** database container
  * **Redis 7** cache/session storage
  * **Cron worker** running background tasks every minute.

---

## Quick Start Guide

### Option A: Local Quick Start (Development / Testing)

```bash
# 1. Run migrations and seed sample database
php cli/migrate.php

# 2. Run verification test suite
php tests/verify.php

# 3. Start development server
php -S localhost:8080 -t public public/index.php
```

Visit: **[http://localhost:8080](http://localhost:8080)**

---

### Option B: Production Docker Deployment

Start the full production multi-container stack:

```bash
# Using Makefile
make up

# Or directly with Docker Compose
docker compose up -d --build
```

Access the health check endpoint:
```bash
curl http://localhost:8080/health
```

---

## Management Commands (Makefile)

| Command | Description |
| :--- | :--- |
| `make up` | Build and start production Docker Compose stack (Nginx, PHP-FPM, PostgreSQL, Redis, Cron) |
| `make down` | Stop and remove production containers |
| `make status` | Display running container status |
| `make logs` | Tail production container logs |
| `make migrate` | Execute CLI database migrations |
| `make cron` | Execute background scheduler manually |
| `make test` | Execute full verification test suite |
| `make health` | Ping `/health` check endpoint |

---

## Directory Structure

```
├── Dockerfile                  # Production PHP 8.3-FPM Docker image
├── docker-compose.yml          # Multi-container orchestration (App, Web, DB, Redis, Cron)
├── Makefile                    # Deployment & management targets
├── .env.example                # Template environment file
├── .env                        # Local environment configuration
├── cli/
│   ├── cron.php                # Production background task runner
│   └── migrate.php             # Database migration CLI tool
├── docker/
│   ├── nginx/                  # Nginx configuration (nginx.conf, default.conf)
│   └── php/                    # OPcache production settings (opcache.ini)
├── public/
│   ├── index.php               # Entry point, router, security middleware
│   ├── css/                    # Moodle Boost Theme stylesheet (moodle-boost.css)
│   └── js/                     # SCORM 1.2 & 2004 runtime bridge (scorm-api.js)
├── src/
│   ├── Config.php              # Environment variable loader
│   ├── Database.php            # Multi-driver PDO abstraction (SQLite, PostgreSQL, MySQL)
│   ├── Logger.php              # Structured logger
│   ├── ErrorHandler.php        # Exception and fatal error handler
│   ├── Middleware/             # Security headers middleware
│   ├── Models/                 # Course, Section, Activity, User, Completion, ContentItem
│   ├── CourseFormats/          # Topics, Weeks, Social, Single Activity formats
│   ├── Hierarchy/              # Recursive course & subsection tree builder
│   ├── Availability/           # Condition engine (Date, Grade, Completion, Profile, Cohort)
│   ├── Completion/             # Manual & automatic completion manager
│   ├── ContentBank/            # Repository manager & H5P runner
│   └── Standards/              # ScormEngine, ImsCpEngine, LtiAdvantage
├── storage/
│   ├── app.sqlite              # SQLite database (when DB_CONNECTION=sqlite)
│   ├── logs/app.log            # Application log file
│   └── lti_keys.json           # 2048-bit RSA keypair for LTI 1.3 Advantage
├── tests/
│   └── verify.php              # Verification test suite
└── views/                      # Moodle Boost templates (Course, SCORM, IMS CP, H5P, LTI)
```

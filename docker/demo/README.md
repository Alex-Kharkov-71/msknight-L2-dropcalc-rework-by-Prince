# DropCalc public demo (Docker)

1. `cp env.example .env` and set both passwords.
2. Put the anonymised dump (`demo_dump.sql.gz` from `anonymize_demo.py`) to `initdb/10_demo_dump.sql.gz`.
3. `docker compose up -d --build` (the first start loads the dump; to reload it: `docker compose down -v`).
4. Put your front nginx/TLS in front of `127.0.0.1:8081`.

Isolation: the `php` and `db` containers sit in an internal network (no internet); the DB is not published; the code
is mounted read-only; the DB user has SELECT only; no admin account exists (anonymisation sets every accessLevel to 0).
Update: `git pull && docker compose restart php`.

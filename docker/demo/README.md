# DropCalc public demo (Docker, one container: apache + php; database on the host)

1. Host MariaDB: add `172.30.20.1` to the listen addresses (like 172.30.10.1 for the forum), restart it
   (the demo network must exist first: `docker compose up -d` once, then restart MariaDB).
   Firewall (nftables): see nftables-demo.txt - one `input` rule for the container -> MariaDB. Nothing is added to `forward`,
   so with `policy drop` the container has no internet and cannot reach any other network.
2. `mariadb < demo_setup.sql` (set the password first). The user exists only for 172.30.20.% and sees only demo_* databases.
3. Optional: `cp env.example .env` to change the password/DB names (defaults: user demo_ro, password change-me, as in demo_setup.sql).
4. `docker compose up -d --build`; the front nginx proxies to 127.0.0.1:8081.
5. Check: `docker compose exec php php -r 'var_dump((bool)mysqli_connect("172.30.20.1", getenv("DB_USER"), getenv("DB_PASS"), getenv("DB_GAME1")));'`

The copy with real data must live in ANOTHER network/subnet with its own DB user; never give it or its network access to demo_*.
Update: `git pull && docker compose restart php`.

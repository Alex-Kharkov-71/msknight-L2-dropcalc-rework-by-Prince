# Публичный DropCalc (info.wolfempire.net): контейнер на VPS + копия баз раз в час

Контейнер тот же, что у демо (Apache+PHP, образ собирается из `../demo`), но с реальными копиями баз `pub_*`.
Копии заливает домашний сервер скриптом `scripts/sync-to-public.sh` (подробности: `docs/PUBLIC_MIRROR_RU.md`).

Как обновляется база: скрипт грузит дамп в временную базу `pub_*__new`, правит её (пароли → хеш с секретом, почта/IP стираются,
почта и макросы очищаются), затем **одним атомарным `RENAME TABLE`** подменяет таблицы. Сайт всё время видит либо старую, либо новую
копию целиком, ничего не пропадает на время загрузки. Собственные таблицы DropCalc (`knightdrop`, `knightsettings`, `knightipok`,
`knightimportstat`) не копируются и не затираются.

## Порядок
1. `git clone`/`git pull` проекта в `/opt/new-dropcalc` на VPS (общая папка с демо).
2. MariaDB: слушать ещё и `172.30.30.1` (сеть создаётся первым `docker compose up`); nftables - `nftables-info.txt`.
   Доступ домашнего сервера к MariaDB - через туннель (WireGuard) или порт 3306 только для IP дома.
3. `info_setup.sql`: пароли и `HOME_IP` подставить, выполнить (создаёт пользователей `sync` и `dropcalc`).
4. Дома: `scripts/sync.conf.example` → `/etc/dropcalc-sync.conf`: `LOGIN_PAIR="l2login:pub_login"`,
   `GAME_PAIRS=("l2s1:pub_l2s1" "l2s2:pub_l2s2")`, `PEPPER` (`openssl rand -hex 32`). Запустить `scripts/sync-to-public.sh`
   вручную один раз, потом cron `0 * * * *`.
5. На VPS создать собственные таблицы DropCalc (если ещё нет) и выдать права записи на них:
   `mariadb pub_login < sql/install_login_db.sql; mariadb pub_l2s1 < sql/install_game_db.sql; mariadb pub_l2s2 < sql/install_game_db.sql`,
   затем GRANT из конца `info_setup.sql`.
6. Настройки сайта (`knightsettings`) перенести один раз с домашнего: `mysqldump l2s1 knightsettings | mariadb -h <vps> pub_l2s1`
   (то же для l2s2), затем `UPDATE knightsettings SET allowpassreset = 0, register_allow = 0;` на VPS.
   Страница настроек на публичном сайте закрыта nginx-ом, поэтому только так.
7. `cp env.example .env` (пароль `dropcalc` и тот же `PEPPER`), `docker compose up -d --build`.
8. nginx: `nginx-info.conf` в `/etc/nginx/conf.d/`, `nginx -t && systemctl reload nginx`. HTTPS потом: `certbot --nginx -d info.wolfempire.net`.

Проверка: `curl -I http://info.wolfempire.net/` → 200; вход под игровым аккаунтом (пароль хешируется с `PEPPER` и совпадает с копией).

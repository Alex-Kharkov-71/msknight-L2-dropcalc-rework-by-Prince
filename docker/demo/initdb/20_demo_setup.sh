#!/bin/sh
# Runs once after the dump is loaded: read-only DB user for the site + demo settings (guests may browse, nobody can register/administer).
mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" <<SQL
CREATE USER 'demo_ro'@'%' IDENTIFIED BY '$DB_PASS';
GRANT SELECT ON \`$DB_LOGIN\`.* TO 'demo_ro'@'%';
GRANT SELECT ON \`$DB_GAME1\`.* TO 'demo_ro'@'%';
GRANT SELECT ON \`$DB_GAME2\`.* TO 'demo_ro'@'%';
GRANT SELECT ON \`$DB_GAME3\`.* TO 'demo_ro'@'%';
UPDATE \`$DB_GAME1\`.knightsettings SET register_allow = 0, guest_allow = 1, guest_user_maps = 1;
UPDATE \`$DB_GAME2\`.knightsettings SET register_allow = 0, guest_allow = 1, guest_user_maps = 1;
UPDATE \`$DB_GAME3\`.knightsettings SET register_allow = 0, guest_allow = 1, guest_user_maps = 1;
SQL

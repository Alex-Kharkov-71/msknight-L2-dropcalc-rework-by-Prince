-- Run ONCE on the VPS MariaDB (as root). Replace the two passwords first.
-- 1) the user the HOME server uses to load the copies: full rights only on pub_* databases, only from the home/tunnel address
CREATE USER IF NOT EXISTS 'sync'@'HOME_IP' IDENTIFIED BY 'CHANGE_ME_sync';
GRANT ALL ON `pub\_%`.* TO 'sync'@'HOME_IP';
-- 2) the user of the DropCalc container: reads everything, writes only its own tables
CREATE USER IF NOT EXISTS 'dropcalc'@'172.30.30.%' IDENTIFIED BY 'CHANGE_ME_dropcalc';
GRANT SELECT ON `pub\_%`.* TO 'dropcalc'@'172.30.30.%';
-- own tables (created by sql/install_*.sql in step 3 of README.md); not touched by the hourly copy
-- run the GRANTs below AFTER step 3:
--   GRANT INSERT, UPDATE, DELETE ON pub_login.knightdrop TO 'dropcalc'@'172.30.30.%';
--   GRANT INSERT, UPDATE, DELETE ON pub_login.knightipok TO 'dropcalc'@'172.30.30.%';
--   (and the same for pub_l2s1 and pub_l2s2: knightsettings, knightimportstat, knightipok)

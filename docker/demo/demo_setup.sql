-- Run once on the host MariaDB. Only the anonymised demo_* databases, only from the demo network, SELECT only.
CREATE USER IF NOT EXISTS 'demo_ro'@'172.30.20.%' IDENTIFIED BY 'change-me';
GRANT SELECT ON demo_l2login.* TO 'demo_ro'@'172.30.20.%';
GRANT SELECT ON demo_l2s1.* TO 'demo_ro'@'172.30.20.%';
GRANT SELECT ON demo_l2s2.* TO 'demo_ro'@'172.30.20.%';
GRANT SELECT ON demo_l2s3.* TO 'demo_ro'@'172.30.20.%';
-- Demo mode of the site: guests may browse, nobody can register or administer.
UPDATE demo_l2s1.knightsettings SET register_allow = 0, guest_allow = 1, guest_user_maps = 1;
UPDATE demo_l2s2.knightsettings SET register_allow = 0, guest_allow = 1, guest_user_maps = 1;
-- (the third server is not part of the demo; add its UPDATE here if you ever include demo_l2s3)

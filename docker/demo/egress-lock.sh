#!/bin/sh
# Optional but recommended: the demo container may talk ONLY to the host MariaDB (172.30.20.1:3306), nothing else.
# Run as root after `docker compose up -d`; make it persistent (e.g. a systemd unit or iptables-persistent).
iptables -N DEMO-EGRESS 2>/dev/null || iptables -F DEMO-EGRESS
iptables -A DEMO-EGRESS -m conntrack --ctstate ESTABLISHED,RELATED -j RETURN
iptables -A DEMO-EGRESS -j DROP
iptables -C DOCKER-USER -s 172.30.20.0/24 -j DEMO-EGRESS 2>/dev/null || iptables -I DOCKER-USER -s 172.30.20.0/24 -j DEMO-EGRESS
# traffic to the host itself (MariaDB on 172.30.20.1) does not pass through FORWARD, so it keeps working;
# everything leaving the container towards other hosts/networks is dropped.

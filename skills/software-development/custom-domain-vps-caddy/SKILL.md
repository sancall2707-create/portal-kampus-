---
name: custom-domain-vps-caddy
description: "Use when attaching a domain or debugging 502 on VPS apps."
---

# Host an app on the shared VPS behind Caddy (domain attach + 502 triage)

Trigger: "masukin projek ke domain X", registrar/hosting name (Cloudhost etc.), domain + VPS, or the live domain showing 502/500/down.

## Steps
1. Ask only: which product (VPS vs shared cPanel hosting), can user edit DNS panel. Recommend app stays on VPS: A record + Caddy (auto SSL).
2. Inspect without reading other projects: `sudo ss -ltnp | grep -E ':(80|443) '`, `systemctl is-active caddy`, `which caddy nginx`, VPS public IP `curl -s ifconfig.me`. A running Caddy owns 80/443 and serves OTHER projects: do not read its Caddyfile contents; only `grep -c <domain>` to confirm domain absent.
3. Current DNS: `dig +short <domain> A @8.8.8.8` and `dig +short <domain> NS`. Tell user records to set: `A @` and `A www` -> VPS IP, delete old A records, CNAME www must become A.
4. Add config now (safe, no reload): `sudo cp -a Caddyfile Caddyfile.bak-<tag>`, append one block via `printf ... | sudo tee -a` (flagged but auto-approved), `sudo caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile`. Block: `<domain>, www.<domain> { reverse_proxy 127.0.0.1:<port> }`. Writing the file does not affect the running Caddy; existing sites untouched.
5. Reload (`sudo systemctl reload caddy`) only after DNS points to the VPS: otherwise ACME fails for the new domain (only that domain, but noisy). Then set `APP_URL=https://<domain>` in app `.env`, `php artisan config:clear`.
5b. Verify end state, not just DNS: authoritative `dig` shows VPS IP AND `curl -sI https://<domain>/login` shows `server: Caddy` (or `via`), not the old host. A 200 with the app's brand text can still come from the OLD host, so check the `server` header and `curl -w %{remote_ip}`. Do not set `APP_URL` while the domain still resolves to the old IP; `APP_URL` in `.env` may hold another project's port, so replace it only after verification.
6. Make the app server permanent (systemd) since `artisan serve` dies with the shell; template units and verification in `references/caddy-app-systemd.md`. Mention email/MX on the old host breaks if DNS moved.

## 502 / site down triage (domain already live)
Work outward from Caddy, not from Cloudflare: the edge only relays the VPS's 502. Do not start by touching DNS or the CDN.
1. `dig +short <domain> A @8.8.8.8` — CDN IPs (104.x / 172.6x, Cloudflare) mean routing is fine and the fault is on the VPS.
2. `journalctl -u caddy -n 20 --no-pager` — the `err_trace` names the exact upstream, e.g. `dial tcp 127.0.0.1:8030: connect: connection refused`.
3. `ss -ltn | grep <port>` and `curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:<port>` — confirm which tier is dead.
4. `systemctl list-units --all --no-pager | grep -iE '<app>|artisan|maria'` — no unit at all means the process was started by hand from a shell and is gone. Check the DB too: the app can be down, or up with its DB gone.
5. Restore in dependency order: DB, then app, then `curl` local port → `curl https://<domain>/` (200) → a protected route like `/agendas` (302 to login is the pass). Persist both as systemd units before telling the user it is fixed.

## Pitfalls
- A project's database is often its OWN mariadbd instance (own datadir under the project, non-default port such as 3307) started by hand — not the system MariaDB. Confirm with `grep '^DB_' .env` + `ss -ltn`, and locate the datadir with `find / -maxdepth 5 -type d -name '<db_name>'`. A failed system `mariadb.service` (`status=203/EXEC` on `ExecStartPost=/etc/mysql/debian-start`) is a missing file in a different service and does not prove the app's DB is down; leave it alone when it belongs to other projects.
- `.env` copied from a dev machine carries dev ports: `APP_URL=http://127.0.0.1:<devport>` and a `DB_PORT` that exists only on the PC. Set `APP_URL` to the real `https://<domain>` and `php artisan config:clear` after changing it.
- Run artisan as the user that owns `storage/`: if `storage/logs` is `www:www`, plain `php artisan ...` fails with "could not be opened in append mode: Permission denied", which buries the real error (e.g. DB connection refused). Use `sudo -u www php artisan ...`, and run the app service as that user too.
- Verify user's DNS edit against the registrar's authoritative nameservers (`dig +short <domain> A @<ns from NS lookup>`), not only 8.8.8.8: if the authority still shows the old IP, the change was not saved or edited in the wrong zone (cPanel zone editor vs registrar DNS zone). Not a cache issue.
- Zone serial can rise (user saved SOMETHING) while the A value stays old: the wrong record (NS/TXT/CNAME) was edited or an old A remains. Compare `dig <domain> SOA @<ns> +short` serial before/after and ask for the typed record list. NS record TTL (e.g. 1h) is irrelevant; only the A record matters.
- Reloading Caddy before DNS is right is safe for other sites (only the new domain's ACME challenge fails and retries), but offer to wait; reload only on user's explicit OK.
- User screenshots often arrive as placeholders (unreadable); ask them to type record list (type, name, value) instead of resending.
- User may say they moved the project folder to a panel ("multi web"): re-check path on disk and `/proc/<pid>/cwd` of the port; if not found, ask path/panel/same VPS instead of searching other projects' dirs.

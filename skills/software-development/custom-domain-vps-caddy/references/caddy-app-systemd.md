# Persistent service units for an app behind Caddy

`artisan serve` / `mariadbd` started from an interactive shell or a background terminal die when the session ends; a live domain then returns 502 with `connection refused` on the upstream port. Convert both tiers to systemd units once and the site survives shell exit and reboot.

## App (Laravel, php artisan serve)

```ini
[Unit]
Description=<App> di 127.0.0.1:<port> di belakang Caddy
After=network.target <db-unit>.service
Wants=<db-unit>.service
StartLimitIntervalSec=0

[Service]
Type=simple
User=www
Group=www
WorkingDirectory=/home/ubuntu/<project>
Environment=PHP_CLI_SERVER_WORKERS=4
ExecStart=/usr/bin/php artisan serve --host=127.0.0.1 --port=<port>
Restart=always
RestartSec=3
KillMode=control-group
TimeoutStopSec=10
LimitNOFILE=65536

[Install]
WantedBy=multi-user.target
```

- `User=www` when `storage/`, `bootstrap/cache` and `.env` are owned by `www`; otherwise the service cannot write logs and every request logs a permission error. Check with `ls -ld storage bootstrap/cache` and `sudo -u www test -r .env`.
- `PHP_CLI_SERVER_WORKERS=4` keeps artisan serve usable behind a reverse proxy (single worker queues requests).

## Dedicated database instance (mariadbd on its own datadir/port)

```ini
[Unit]
Description=MariaDB khusus <App> (127.0.0.1:<dbport>)
After=network.target
StartLimitIntervalSec=0

[Service]
Type=simple
User=<owner of datadir>
Group=<owner of datadir>
ExecStart=/usr/sbin/mariadbd --datadir=/home/ubuntu/<project>-db/data --port=<dbport> \
  --bind-address=127.0.0.1 --socket=/home/ubuntu/<project>-db/mysql.sock \
  --pid-file=/home/ubuntu/<project>-db/mysqld.pid
Restart=always
RestartSec=3
LimitNOFILE=65536
KillMode=mixed
TimeoutStopSec=30

[Install]
WantedBy=multi-user.target
```

- Give it its own `--socket` and `--pid-file`; the default `/run/mysqld/mysqld.sock` collides with the system instance.
- `User=` must equal the owner of the datadir (often the login user, not `mysql`), otherwise mariadbd aborts on file permissions.
- The port must match `DB_PORT` in the app's `.env`; do not "fix" the app by pointing it at the system 3306 when the data lives in the project datadir (that database will be missing).

## Install and verify

```bash
sudo cp /tmp/<name>.service /etc/systemd/system/<name>.service
sudo systemctl daemon-reload
sudo systemctl enable --now <db-unit> <app-unit>
systemctl is-enabled <db-unit> <app-unit>   # both: enabled
systemctl is-active  <db-unit> <app-unit>   # both: active
ss -ltn | grep -E ':<dbport>|:<port>'
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:<port>/    # 200
curl -s -o /dev/null -w '%{http_code}\n' https://<domain>/           # 200
```

`enabled` is the part that matters after a reboot; without it the unit works until the next restart and the domain goes back to 502.

## Data checks after the DB is back

```bash
cd /home/ubuntu/<project> && sudo -u www php artisan migrate:status | tail -5
sudo -u www php artisan config:clear
```

Run these as the storage owner (see SKILL.md pitfall) so a permission error does not mask a real DB error in the log.

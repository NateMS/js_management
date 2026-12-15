# Cobra-Coach

J&S Kurs-Management Web-applikation

Dieses Tool erlaubt es, eine einfache Übersicht über anstehende und besuchte J&S Kurse der Leiter deiner Riege zu haben.

Laravel 11 + Jetstream (Livewire) + Tailwind CSS 3 + Vite, on MariaDB.

## First run

Only Docker is needed, and [devdoor](https://github.com/NateMS/devdoor) running
beside this checkout: the one front door every project's dev stack shares
(`*.test` DNS and the trusted certificate are set up there, once per machine).

```bash
docker compose up -d        # builds, installs, migrates
docker compose exec app php artisan db:seed
```

The first start takes a few minutes: the app installs the PHP and Node
dependencies. `docker compose logs -f app` shows how far it is.

## Addresses

The hostnames have a hyphen where the repository has an underscore.

- https://js-management.test — the application (sign in as `user1@example.com`
  … `user4@example.com`, password `password`: the seeder's accounts, `USER1_*`
  … `USER4_*` in `.env`)
- https://mail.js-management.test — Mailpit, every mail the application sent
- MariaDB at `127.0.0.1:3307` from the host (`js_management` / `js_management`),
  `DB_HOST_PORT` in `.env`

## Day to day

```bash
docker compose up -d / down                  # start, stop (the database is kept)
docker compose logs -f app                   # server, queue, logs, Vite
docker compose exec app …                    # artisan, composer, pnpm
docker compose exec app php artisan test     # the suite, in its own database (js_management_testing)
docker compose exec app vendor/bin/pint      # format
docker compose exec app php artisan migrate:fresh --seed
```

`exec`, not `run`: a `docker compose run` container carries the app's labels,
and the door would send it requests too.

The course mails (end of a course today, start in a week) go out when
`/notify-courses?key=…` is called with `NOTIFY_KEY`; nothing in this
repository calls it. Set `NOTIFY_KEY` in `.env` and open
https://js-management.test/notify-courses?key=… to see them in Mailpit.

## How it runs

- **Front door**: devdoor finds the routes in the `caddy` labels in
  `compose.yaml`. It terminates TLS and forwards plain HTTP, so the app
  believes its forwarded headers (`TRUSTED_PROXIES` in `.env`,
  `config/trustedproxy.php`); production leaves it unset.
- **app** (`docker/app/Dockerfile`): PHP 8.4, Composer, Node 22 and pnpm. Its
  entrypoint creates `.env`, installs what is missing, generates the key,
  links the storage and migrates; then `composer run dev` runs `artisan serve`,
  the queue worker (the queue is `database`), Pail and Vite
  (https://vite.js-management.test) under concurrently.
- **mariadb**: MariaDB 11. The test database is created beside the
  development one on the volume's first boot (`database/docker/`).
- **mailpit**: catches every mail; nothing leaves the machine.

## Production

The application runs on a PHP web host, copied there by
`.github/workflows/deploy.yml` on every push to `main`:

1. Composer installs without the dev packages, and pnpm builds the assets.
2. rsync copies the checkout to the host over SSH (not `.env`, `.htaccess`,
   `.git` or `node_modules`), and the storage permissions are set.
3. A request to the site's `/deploy` with `DEPLOY_KEY` (`DeploymentController`)
   migrates (and seeds on the first deploy) and caches the configuration,
   routes and views.

The host's own `.env` holds production's settings.

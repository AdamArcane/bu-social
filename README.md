# BeU Social

![BeU Social lighthouse logo](public/images/brand/bu-social-logo.png)

**A place to be you.**

You don't have to fit in to belong. [BeU Social](https://busocial.net) is a community for real conversations, everyday interests, and people who want to get to know one another at their own pace. Show up as you are, including when you are still figuring things out.

This repository contains the Laravel application behind BeU Social. It builds on the modular [Liberu Social Network](https://github.com/liberusoftware/project-social-network-laravel-filament) platform and adds BeU Social's member experience, community design, onboarding, privacy controls, and safety features.

## What members can do

- Follow people and read a combined feed of posts and group discussions.
- Share posts with an audience they choose, reply, react, and find conversations through groups.
- Send direct messages, manage message requests, and choose who can reach them.
- Keep a small Circle of close connections and set privacy and safety preferences.
- Check in, save private reflections, send kind words, and let someone know they are thinking of them.
- Join starter groups, discover people, and move through a short welcome flow at their own pace.
- Report harmful content and access community guidelines and support resources.

Live notification counts, conversations, and new-post indicators use polling by default. Laravel Reverb can add quicker, content-free WebSocket nudges while keeping polling as a fallback. The application also contains Liberu's broader modules and Filament panels; an installed module does not mean every upstream screen is part of the BeU Social member experience.

## Stack and layout

| Area | Technology |
| --- | --- |
| Application | PHP 8.5, Laravel 13 |
| Member interface | Livewire 4, Alpine.js, Tailwind CSS 4 |
| Administration | Filament 5 |
| Real-time transport | Laravel Reverb, optional |
| Assets | Vite 8, npm |
| Data | Laravel-supported SQL database; SQLite is the local default |

- `packages/bu-social/` contains the BeU Social member experience and product rules.
- `modules/` contains the social and foundation domains and their API, Livewire, and Filament adapters.
- `app/` and `routes/` compose the host application and its panels.
- `themes/` contains the replaceable Liberu themes.
- `public/images/brand/` contains the BeU Social lighthouse assets.

The `bu` namespace is an internal package name retained from the project's earlier working title. The public product is BeU Social.

## Local setup

You need PHP 8.5 with the extensions required by Composer, Composer 2, Node.js and npm, and a supported SQL database. The example environment uses SQLite. Composer may need access to the package repositories declared in `composer.json`.

```bash
git clone https://github.com/AdamArcane/bu-social.git
cd bu-social

composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
```

Set `APP_URL` to `http://127.0.0.1:8000` for the local PHP server, and configure database and mail values in `.env` before continuing. The example uses SQLite. Do not commit `.env` or use example values in production.

```bash
npm ci
npm run build

php artisan migrate
php artisan storage:link
php artisan serve
```

To create the base team, roles, admin user, and starter groups locally, set `SEED_ADMIN_PASSWORD` in `.env` and run `php artisan db:seed`. The default seeder creates `admin@example.com`. For a populated local preview, `php artisan db:seed --class=DemoCommunitySeeder` adds fictional members and discussions; this seeder refuses to run in production.

Run `npm run dev` alongside the PHP server when working on frontend assets. If you use queued jobs, also ruxn `php artisan queue:work`. The default `.env.example` uses database queue, cache, and session stores, so migrations must run before those features are used.

### Optional live updates

Polling works without Reverb. To enable WebSockets, give `REVERB_APP_ID`, `REVERB_APP_KEY`, and `REVERB_APP_SECRET` distinct values, run `php artisan reverb:start` under a managed process, and proxy `BU_LIVE_SOCKET_PATH` (default `/bu-live`) to that process. Set `REVERB_HOST`, `REVERB_PORT`, and `REVERB_SCHEME` to the public endpoint the server uses to publish nudges. Keep `BROADCAST_CONNECTION` as configured for the rest of the application; BeU Social uses its own `bu` broadcasting connection. See the example proxy in [`.ddev/nginx/bu-live.conf`](.ddev/nginx/bu-live.conf).

## Development

```bash
composer validate --strictd
php artisan test
vendor/bin/pint --test
npm run build
```

For the underlying module system, see [module development](docs/MODULE_DEVELOPMENT.md) and the [foundation module matrix](docs/FOUNDATION_MODULE_MATRIX.md). The member-facing code and defaults are in [`packages/bu-social/`](packages/bu-social/). Changes to reusable Liberu modules should follow their module boundaries; BeU Social-specific composition belongs in this repository.

## Community and safety

BeU Social is built around connection over attention and belonging without conformity. The [community guidelines](https://busocial.net/guidelines) describe how people are expected to treat one another. The [support page](https://busocial.net/support) provides help resources without requiring an account. These resources do not make BeU Social a crisis service or a replacement for professional support.

## Credits and license

BeU Social is built on the open-source Liberu Social Network project. This repository retains the upstream [MIT license](LICENSE.md) and its copyright notice. BeU Social's product direction and member interface are specific to this fork; upstream Liberu links and badges should not be read as BeU Social service or deployment status.

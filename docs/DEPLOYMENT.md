# Deployment

## Frontend assets are built on the server

`public/build/` (the Vite output) is **not committed**. It is listed in `.gitignore`, and
`git ls-files public/build` is empty. A committed `manifest.json` changes on every build, so it
conflicted on every merge and could go stale or even invalid.

Every deploy therefore has to build the assets itself:

```bash
npm ci && npm run build
```

Run this in the Ploi deploy script after the release is checked out and `composer install` has
finished. **Node.js must be installed on the server.** Without it the site renders with
`Vite manifest not found`.

The same applies to a fresh local install (`npm ci && npm run build`, see the README) and to the
Docker image, which copies the working tree and has no asset build stage of its own: build the
assets before `docker build`, or add a Node build stage if the image is deployed.

## Tests do not need a build

`tests/TestCase.php` calls `withoutVite()`, so the suite runs on a clean checkout with no
`public/build/`.

## One-time ordering warning for the first deploy that carries this change

The production Ploi deploy script currently contains:

```bash
git restore -- public/build/manifest.json
```

before `git checkout --detach "$target"`.

1. **Keep that line for the first deploy that carries the change which untracks `public/build/`.**
   The server's copy of the file is still tracked at that point, and the checkout then removes it
   cleanly.
2. **Remove that line immediately afterwards.** Once the file is untracked, `git restore` on that
   path fails (`pathspec ... did not match`), and under `set -e` that breaks the next deploy.
3. Make sure `npm ci && npm run build` runs after the checkout in the same script.

The deploy script lives in Ploi, not in this repository; edit it there.

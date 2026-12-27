# KavyaSetu — a bridge connecting poets and poems

A poem sharing web app built with **Laravel 12 (PHP 8.2)**. Poets can publish poems, keep drafts private, and browse a public feed of published work.

## Features

- **Publish poems** — title + body, with clean slug-based URLs (`/poems/{slug}`)
- **Slugs follow titles** — editing a poem's title regenerates its slug, so the URL changes with the title (there is no way to set the slug by hand: the edit form has no slug field and `PoemUpdateRequest` does not accept one)
- **Drafts stay private** — unpublished poems are visible only to their author (404 for everyone else)
- **Ownership policies** — only the author can edit or delete a poem
- **Auth** — register, login, logout; poem management routes are behind `auth` middleware
- **Public feed** — latest published poems, 12 per page, simple pagination (prev/next links, no numbered pages)
- **My poems** — a personal dashboard of everything you've written (10 per page, vs 12 on the public feed), also simple pagination

## Tech

Laravel, Eloquent ORM, Blade views, Form Requests for validation, Policies for authorization.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# The default .env points at MySQL — create the `kavyasetu` database first
# (skip this step if you switch DB_CONNECTION to sqlite):
#   mysql -u root -p -e "CREATE DATABASE kavyasetu;"
php artisan migrate   # creates users, poems, plus the sessions, cache, and jobs tables
composer run dev        # starts the server, queue listener, log tail (pail) and Vite together (see composer.json `dev` script); use `php artisan serve` alone if you only want the web server
```

Shortcut: `composer run setup` does the install, key generation, migrate,
and frontend build in one go (still create the MySQL database first).

Open `http://127.0.0.1:8000`, register an account, and publish your first poem.

## Deployment

There is currently no live production deployment. Deployment was
attempted on Vercel, but it is not serving the app (see the status
note below), so do not treat any Vercel address as a live URL.

> **Status 2026-12-05:** the production deploy failed again on 2026-12-04 for
> commit `a67cb1c`, after the two failures on 2026-12-03 for `07911df` — and
> as of 2026-12-04 both Vercel project addresses return 404, so there is no
> live version of the site at all (the earlier "still serving the previous
> version" note was wrong). The Vercel build logs need checking, which
> requires Saurav's Vercel access; nothing new goes live until that is resolved.

## Tests

```bash
php artisan test
```

`composer run test` does the same thing after clearing the config cache
(`config:clear`, then `php artisan test`) — use it after changing `.env` or
config files so stale cached config cannot mask a failure. Besides the
Laravel scaffold `ExampleTest`s (one Feature, one Unit), the suite has
`tests/Feature/EmailCaseInsensitivityTest.php` covering case-insensitive
email registration/login. Tests run on PHPUnit 11
(`phpunit/phpunit` ^11.5.3 in `composer.json`) — re-verified 2026-12-11.
The `tests/` tree holds those two `ExampleTest`s, the email test, plus the
shared `TestCase.php` base class (which disables Vite, so the suite needs
no frontend build), counted from `tests/`.

## Project structure

| Path | What it is |
|---|---|
| `app/Http/Controllers/PoemController.php` | Poem CRUD, publishing, ownership checks |
| `app/Http/Controllers/AuthController.php` | Register / login / logout |
| `app/Http/Controllers/Controller.php` | Base controller composing Laravel helper traits |
| `app/` | 9 PHP files in total: 3 controllers, 2 form requests, 2 models, 1 policy (`PoemPolicy`), and 1 provider (`AppServiceProvider`) — counted from `app/` |
| `app/Http/Requests/` | PoemStoreRequest / PoemUpdateRequest input validation |
| `app/Policies/PoemPolicy.php` | Author-only edit/delete ownership rules |
| `app/Models/Poem.php` | Poem model — slugs, publishing, soft deletes |
| `app/Models/User.php` | User model |
| `routes/web.php` | Public poem feed + guest/auth route groups (17 `Route::` declarations: 15 route registrations — 9 GET, 4 POST, 1 PUT, 1 DELETE — inside 2 middleware groups, 13 of them named; re-verified 2026-12-11) |
| `AUTHENTICATION_GUIDE.md` | How authentication works in this app |
| `database/migrations/` | 3 migrations: `create_users_table`, `create_poems_table`, `create_sessions_cache_and_jobs_tables` |
| `database/factories/` + `database/seeders/` | Scaffold `UserFactory` + `DatabaseSeeder` only (the seeder creates one test user, `test@example.com`); no poem factory or seeder yet — counted from `database/` |
| `config/` | 10 config files (`app`, `auth`, `cache`, `database`, `filesystems`, `logging`, `mail`, `queue`, `services`, `session`) — counted from `config/` |
| `composer.json` | 3 runtime dependencies (`php`, `laravel/framework`, `laravel/tinker`) + 7 dev dependencies (`fakerphp/faker`, `laravel/pail`, `laravel/pint`, `laravel/sail`, `mockery/mockery`, `nunomaduro/collision`, `phpunit/phpunit`) — counted from `composer.json` |
| `resources/views/` | 10 Blade views: `auth/` (2), `layouts/` (1), `poems/` (6), `welcome.blade.php` (1) |
| `CHANGELOG.md` | Dated history of what was built |

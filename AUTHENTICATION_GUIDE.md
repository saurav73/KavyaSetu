# Authentication Guide — KavyaSetu

How user authentication works in the KavyaSetu poem sharing app.

## Routes

**Public** (no account needed — anyone can read):

| Method | URL | Action |
|---|---|---|
| GET | `/` | Welcome page |
| GET | `/home` | Redirects to the public poem feed |
| GET | `/poems` | Public poem feed (12 per page) |
| GET | `/poems/{slug}` | Read a published poem |

**Guest only** (`guest` middleware — logged-in users are redirected away):

| Method | URL | Action |
|---|---|---|
| GET | `/register` | Show registration form |
| POST | `/register` | Create the account |
| GET | `/login` | Show login form |
| POST | `/login` | Sign in |

**Logged-in users** (`auth` middleware):

| Method | URL | Action |
|---|---|---|
| POST | `/logout` | Sign out |
| GET | `/my-poems` | Personal dashboard of everything you've written (10 per page) |
| GET | `/poems/create` | New poem form |
| POST | `/poems` | Save a new poem as a draft (visible only to its author) |
| GET | `/poems/{slug}/edit` | Edit form (author only) |
| PUT | `/poems/{slug}` | Update (author only), incl. publish/unpublish via the form's "Publish" checkbox |
| DELETE | `/poems/{slug}` | Delete (author only) |

## Rules

- Anyone can read the public feed and published poems — no account needed.
- Writing, editing, and deleting poems requires an account.
- Drafts (`is_published = false`) return 404 for everyone except the author.
- Edit/delete additionally go through the poem policy: only the author passes.
- The login form has a "Remember me" checkbox; checked logins persist across
  browser restarts via Laravel's remember-me cookie.
- Login regenerates the session ID, logout invalidates the session and its CSRF token.
- The login and register POSTs are rate-limited per IP (`throttle:10,1` and
  `throttle:5,1` in `routes/web.php`), so credential guessing and account
  spam from one address are capped instead of unlimited. Poem writes are
  capped the same way (`throttle:20,1` on create, update, and delete).
- There is no password-reset flow: no `password.request` route exists, so the
  "Forgot your password?" link on the login form never renders (it is guarded
  by `Route::has('password.request')`) and a forgotten password has no
  self-service recovery yet.

## Trying it locally

1. `php artisan serve` and open `http://127.0.0.1:8000`
2. Go to `/register`, create an account (name, email, password min 8 chars)
3. Open `/poems/create`, write a poem — it saves as a draft, visible only to you (the create form has no Publish checkbox)
4. To publish it, open the poem and use Edit to check "Publish this poem" — only then does it appear on the public feed; log out to confirm a draft stays hidden from everyone else

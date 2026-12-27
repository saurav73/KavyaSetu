# KavyaSetu Changelog

## 2026-12-27
- Added the first app-specific tests: `tests/Feature/EmailCaseInsensitivityTest.php` pins down the 2026-12-26 email normalisation (lowercased storage on register, duplicate rejection across cases, case-insensitive login, and the legacy mixed-case as-typed fallback), which previously had no coverage and otherwise depends on the database collation. `tests/TestCase.php` now disables Vite for the suite, since `public/build` is gitignored and rendering any page in a test on a fresh checkout threw `ViteManifestNotFoundException`; the README Tests section was updated to match
- a11y: decorative glyphs in link labels ("Create one →", "← Back to All Poems", "+ Write", and the welcome page's call-to-action arrows) are now wrapped in `aria-hidden` spans, so screen readers no longer announce "right arrow"/"plus" noise around already-clear labels; visible text is unchanged
- a11y: the footer tagline dropped its `opacity-60`: `text-xs` gray-400 at 60% over the gray-900 footer blends to ~3.3:1 contrast, below the WCAG AA 4.5:1 minimum for small text; full gray-400 is ~7:1
- Verified by grep/diff, brace/tag-balance checks, and a computed contrast ratio only: no PHP runtime on this machine, so the new tests could not be executed and `php artisan test`/Blade compilation could not be run

## 2026-12-26
- Email addresses are now treated case-insensitively: register and login lowercase the submitted email before validation, storage, and lookup, since uniqueness/matching otherwise depended on the database collation (MySQL's default is case-insensitive, SQLite compares case-sensitively, so the same address in different cases could register twice there and a differently-cased login would not match); login still falls back to the as-typed address so a pre-existing mixed-case account keeps working
- Poem excerpts now squash whitespace before truncating to 160 characters: verse line breaks and blank lines counted towards the limit and ate the feed/My Poems cards' line-clamp lines, so a poem with short lines previewed only a few words (the poem page still shows the body with its line breaks intact)
- a11y: the mobile menu is now a `<nav aria-label="Mobile">` instead of a plain `<div>` (its links sat outside any navigation landmark), and the desktop nav is named `aria-label="Primary"` so the two landmarks are distinguishable in a screen reader's landmark list
- Verified by grep/diff and brace/tag-balance checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-25
- Poem pagination is now deterministic: the public feed and My Poems ordered only by `created_at`, so poems created in the same second tied and their order could differ between page queries, duplicating or skipping poems across pages; both queries now break ties with `orderByDesc('id')`
- The register form now states "At least 8 characters." under the password field (wired via `aria-describedby`, keeping the error id linked when validation fails): the minimum was only enforced server-side (`min:8`) and in `minlength`, so users learned it from a failed submit
- My Poems no longer loads an avatar from ui-avatars.com, which sent the author's name to a third party on every page load (once per poem) and could shift layout while loading; it now renders a local initial circle, marked decorative since the full name sits beside it
- Verified by grep/diff checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-24
- The edit form's success message now names the resulting visibility ("Poem updated and published." / "Poem updated and saved as a private draft."): that form is also where a poem is published or unpublished, and the bare "Poem updated." left the author unsure whether the Publish toggle had taken effect
- a11y: the skip link's target `<main id="main-content">` is now `tabindex="-1"`: a plain `<main>` is not focusable, so in some browsers activating "Skip to content" scrolled without moving keyboard focus past the nav, and the next Tab landed back in the header
- The empty public feed now offers a next step instead of a dead end: it said "be the first to share yours!" with no link, even though guests cannot write until they register; signed-in poets now get a "Write a Poem" button and guests a "Join to Share Yours" button (the copy also now says "No published poems yet", since drafts never appear in the feed)
- Verified by grep/diff and Blade directive/comment-balance checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-23
- Login and register now honour the intended destination: the auth middleware stores the page a logged-out visitor was heading for (e.g. `/poems/create`), but login always landed on My Poems and register always on the feed, losing it. Both use `redirect()->intended()` with the previous landing page as fallback, so the no-intended case is unchanged
- The create form now says a new poem saves as a private draft, published later from Edit, and its button reads "Save Draft": the header ("Share your creativity with the world") and "Save Poem" button implied immediate sharing, but `PoemStoreRequest` accepts no `is_published` field and every new poem is author-only until published
- The edit page title now names the poem ("Edit: <title>", escaped with `e()` since inline `@section` content is yielded raw into `<head>`): it was the generic "Edit Poem" for every poem, so open edit tabs and history entries could not be told apart, unlike the poem page which already titles itself with the poem
- Verified by grep/diff and brace-balance checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-22
- Security: `PoemPolicy::view()` returned `true` for every poem, so the policy itself granted draft access to anyone and only `PoemController::show`'s 404 hid drafts; any future `authorize('view')` or `@can` check would have exposed them. Published poems stay public, drafts are now author-only in the policy too (the controller 404 is unchanged, so draft existence still is not leaked)
- Delete confirmations now name the poem ("Delete “<title>”?") on My Poems and the poem page: both dialogs said only "Delete this poem?", so on My Poems a misclick gave no chance to notice the wrong poem was about to be deleted. The title is passed via an escaped `data-title` attribute and read through `dataset`, so quotes in a title cannot break the inline handler
- A draft poem's page now shows a Draft badge (matching the My Poems colours) with a note that only the author can see it and publishing happens from Edit: it previously looked identical to a published poem's page, with no on-page sign it was still private. Published pages are unchanged
- Verified by grep/diff and directive/brace-balance checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-21
- Security: poem update (`PUT /poems/{slug}`) and delete (`DELETE /poems/{slug}`) were the only authenticated writes with no rate limit after poem creation was throttled on 2026-12-16, so a scripted account could churn edits/deletes unbounded; both now carry `throttle:20,1` in `routes/web.php`, documented in `AUTHENTICATION_GUIDE.md`
- a11y: the register confirm-password field had no link to the password error, even though a confirmation mismatch is reported on the `password` field, so a screen-reader user tabbing to Confirm password heard nothing about why it failed; it now gets `aria-invalid`/`aria-describedby` pointing at `password-error` whenever that error exists, like the password field itself
- a11y: every Edit/Delete control announced only "Edit"/"Delete", so on My Poems a screen-reader user could not tell which poem a menu item acted on; the My Poems menu items and the poem page's Edit/Delete controls now carry `aria-label="Edit <title>"` / `aria-label="Delete <title>"`, matching the poem-action buttons named on 2026-12-19
- Verified by grep/diff checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-20
- The mobile menu now closes on an outside click, resetting `aria-expanded`: Escape already closed it and both the user dropdown and the My Poems poem-action menus closed on outside click, but the mobile menu stayed open over the page until its button was tapped again (clicks on the menu or its button are excluded, so toggling still works)
- Poem body is now capped at 100,000 characters (`max:100000` in `PoemStoreRequest`/`PoemUpdateRequest` with a custom message, mirrored by `maxlength="100000"` on the create/edit textareas): the title was capped at 255 but the `longText` body had no upper bound, so one poem could store megabytes; 100k characters is far beyond any poem
- a11y: the user menu button removed its focus outline (`focus:outline-none`) with no replacement, so keyboard users tabbing to it saw no focus indicator; it now shows an indigo `focus-visible` ring like the auth form controls
- Verified by grep/diff checks and a node syntax check of the edited inline script only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-19
- Registration password is now capped at 255 characters (`max:255` in `AuthController::register`, mirrored by `maxlength="255"` on both register password fields): name and email were already capped, but the password had no upper bound, so an arbitrarily long value reached the hasher. Login deliberately stays uncapped so an account created before this limit with a longer password can still sign in
- a11y: every My Poems action (three-dot) button announced the identical "Poem actions", so a screen-reader user could not tell which poem a menu belonged to; the label now reads "Actions for <poem title>"
- a11y: closing the user, mobile, or poem-action menus with Escape left focus inside the now-hidden menu, dropping it to `<body>`; when focus was inside a closing menu it now returns to that menu's button, and focus elsewhere is untouched
- Verified by grep/diff checks and a node syntax check of the edited inline scripts only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-18
- Login password validation now requires a string (`required|string` in `AuthController::login`): register and the login email rule already did, but the bare `required` let a crafted `password[]=` array pass validation and reach `Auth::attempt()` where a string is expected
- A ticked "Remember me" no longer resets after a failed login: the failure redirect flashed only the email (`onlyInput('email')`) and the checkbox never read old input, so the retry silently signed in without remember-me; `remember` is now flashed and the checkbox repopulates via `@checked(old('remember'))`
- a11y: the poem page's created/edited dates and the My Poems relative date are now `<time datetime>` elements with ISO 8601 values, matching the feed card; they were plain text, so assistive tech and parsers had no machine-readable date (visible text unchanged)
- Verified by grep/diff checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-17
- Fixed the edit form silently re-checking "Publish this poem" after a validation error: an unchecked checkbox sends no field, so `old('is_published', $poem->is_published)` fell back to the stored state; when old input exists it is now trusted (absent means unchecked), with the stored value only used on a fresh page load
- a11y: the user dropdown, mobile menu, and My Poems poem-action menus could only be closed by clicking outside them; Escape now closes each and resets `aria-expanded`, mirroring the outside-click handlers
- Added a meta description (site-wide default in the layout, the poem's excerpt on poem pages, whitespace squashed to one line) — no page had one before — and escaped the user-written poem title/excerpt with `e()` before they enter `<head>`, since inline `@section` content is yielded raw and a markup-bearing title was previously emitted unescaped inside `<title>`
- Verified by grep/diff checks and a node syntax check of the edited inline scripts only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-16
- Security: poem creation (`POST /poems`) had no rate limit even after login/register were throttled on 2026-12-15, so a scripted account could spam poems unbounded; it now carries `throttle:20,1` middleware in `routes/web.php`
- a11y: the plus icon beside the "Write New" link on the feed was the only inline SVG in the views without `aria-hidden`, so assistive tech could announce a meaningless graphic next to the text label; it is now marked decorative like the layout and My Poems icons
- README: the Deployment section opened by claiming the production app is deployed on Vercel, contradicting its own status note that both Vercel addresses return 404 with no live site; it now leads with the no-live-deployment fact
- Verified by grep/diff checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-15
- Security: the login and register POSTs had no rate limit, allowing unlimited credential guessing / account spam from one IP; they now carry `throttle:10,1` and `throttle:5,1` middleware in `routes/web.php`, documented in `AUTHENTICATION_GUIDE.md`
- a11y: poem create/edit forms only showed a validation summary, with no per-field error text tied to the input; title and body now get `aria-invalid`/`aria-describedby` plus an id'd error paragraph when they fail, matching the auth forms
- a11y: the layout nav gave no indication of the current page to assistive tech; Discover/Write/My Poems links (desktop and mobile) now carry `aria-current="page"` on their routes (Discover also on poem detail pages)
- Verified by grep/directive-balance checks only: no PHP runtime on this machine, so `php artisan test`/Blade compilation could not be run

## 2026-12-14
- a11y: auth field errors were plain red text under each input with no programmatic link, so screen readers never tied them to the field; login (email, password) and register (name, email, password) inputs now get `aria-invalid="true"` and `aria-describedby` pointing at the error paragraph's new `id` whenever that field has an error
- Login email is now capped at 255 chars on both sides: the form input gets `maxlength="255"` and `AuthController::login` validates `string|max:255`, mirroring the register rule and the `users.email` column instead of accepting arbitrarily long input only to fail the credential check
- `.env.example` now documents the optional session cookie hardening variables read by `config/session.php` (commented out): `SESSION_SECURE_COOKIE` (set `true` behind HTTPS), `SESSION_HTTP_ONLY`, `SESSION_SAME_SITE`, and `SESSION_EXPIRE_ON_CLOSE`, with their defaults
- a11y: the layout had no skip link, so keyboard users tabbed through the whole nav on every page; a visually-hidden "Skip to content" link is now the first tab stop and jumps to `<main id="main-content">`, appearing only on focus

## 2026-12-13
- Register form now mirrors the remaining server limits: name and email inputs cap at `maxlength="255"` (matching `AuthController::register`'s `max:255` rules, which the 2026-12-12 password/poem mirroring missed), so over-long values are caught in the browser; server rules unchanged
- a11y: login and register pages had no `h1` (their page heading was an `h2`), and the welcome page's three feature titles were plain `div`s under its `h1`; the auth headings are now `h1` and the feature titles are `h2`, with classes unchanged so nothing looks different
- a11y: success flash banners (feed, poem page, My Poems) now carry `role="status"` and the poem create/edit validation summaries carry `role="alert"`, so screen readers announce them instead of leaving them as silent coloured boxes
- `.env.example` now documents the optional `AWS_URL` and `AWS_ENDPOINT` variables (commented out, names only): the s3 disk in `config/filesystems.php` reads both, but nothing in the example file hinted they exist for S3-compatible endpoints or a CDN URL
## 2026-12-12
- a11y: the layout's user-dropdown and mobile-menu buttons had no accessible name (mobile) or expanded state; both now carry `aria-haspopup`/`aria-expanded`/`aria-controls` (mobile also an `aria-label`), the toggle scripts keep `aria-expanded` in sync including the outside-click close, and the decorative chevron/hamburger icons are `aria-hidden`
- a11y: the My Poems per-poem action (three-dot) buttons were unlabelled icon buttons; they now have an `aria-label`, `aria-haspopup`, `aria-expanded`, and `aria-controls` kept in sync by `toggleMenu()` and the outside-click handler (the menu selector now excludes the new `menu-button-*` ids so it cannot hide the buttons themselves), and the avatar image next to the author's name is marked decorative (`alt=""`) instead of announcing "avatar"
- Forms now mirror the server validation limits in the browser: poem create/edit title inputs cap at `maxlength="255"` and body textareas require `minlength="10"` (matching `PoemStoreRequest`/`PoemUpdateRequest`), and both register password fields require `minlength="8"` (matching `AuthController::register`), so those mistakes are caught before submit instead of after a round trip; server rules unchanged

## 2026-12-11
- Dropped the dead `nullable` from the `is_published` rule in `PoemUpdateRequest`: `prepareForValidation()` always merges a boolean for the field (false when the checkbox is unchecked), so it is never absent or null by the time validation runs — plain `boolean` is the whole rule
- Collapsed a double blank line inside `Poem::generateUniqueSlug()` (pint hygiene, no code change)
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the 10 Blade views, 9 `app/` PHP files, 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11.5.3, and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`; no repo-relevant work shipped since 2026-12-10, so no user-facing change today beyond the fixes above. Note: today's push will trigger another Vercel deploy attempt; the result still needs checking with Saurav's Vercel access, and there is still no live site (dead since Feb 2026 per the README status note).

## 2026-12-10
- Fixed unpublishing being impossible: an unchecked "Publish this poem" checkbox sends no field, so `PoemUpdateRequest` validated input omitted `is_published` and `update()` left a published poem published — the request now normalises the absent field to `false` in `prepareForValidation()`, matching the publish/unpublish behaviour `AUTHENTICATION_GUIDE.md` already documented
- Fixed generated slugs that could not be opened or stored: a poem titled "Create" got the slug `create`, but `GET /poems/create` (the write form) is registered before `GET /poems/{poem:slug}`, so it could never be viewed — `create` is now treated as taken; the slug base is also capped at 248 chars so the 7-char collision suffix cannot overflow the 255-char `slug` column for near-maximum-length titles
- Fixed `word_count` for non-Latin scripts: `str_word_count()` only recognises ASCII letters, so a Devanagari poem counted as 0 words with a permanent 1-minute reading time — the accessor now counts whitespace-separated tokens
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations, the 10 Blade views, 9 `app/` PHP files, 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11.5.3, and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`; no repo-relevant work shipped since 2026-12-09, so no user-facing change today beyond the fixes above. Note: today's push will trigger another Vercel deploy attempt; the result still needs checking with Saurav's Vercel access, and there is still no live site (dead since Feb 2026 per the README status note).

## 2026-12-09
- Fixed slug generation colliding with soft-deleted poems: `Poem::generateUniqueSlug()` checked uniqueness without trashed rows, but the `slug` column has a unique index, so recreating a poem with the same title as a deleted one passed the check and then failed the insert — the check now uses `withTrashed()`, so such slugs get suffixed instead
- Fixed `PoemPolicy` view checks auto-denying guests: `viewAny()` and `view()` type-hinted a non-nullable `User`, so Laravel denied guests before the method body ran despite the "anyone can see" docblocks — the user is now nullable; the class docblock also no longer claims only the author may create a poem (`create()` allows any logged-in user)
- Removed `strip_tags()` from the `excerpt` and `word_count` accessors: poem bodies are plain text (rendered escaped, edited in a plain textarea), so it only deleted literal angle-bracket text such as `<3` from card excerpts and undercounted words
- Typed `User::poems()` as `HasMany`, mirroring `Poem::user()`'s `BelongsTo` return type
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations, the 10 Blade views, 9 `app/` PHP files, 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11.5.3, and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`; no repo-relevant work shipped since 2026-12-08, so no user-facing change today beyond the fixes above. Note: today's push will trigger another Vercel deploy attempt; the result still needs checking with Saurav's Vercel access, and there is still no live site.

## 2026-12-08
- Fixed the stale comment in the `Poem` model's `updating` hook: it said the slug regenerates "if the slug wasn't manually changed", implying a manual slug change is possible — there is no such option (no slug field in the edit form, `PoemUpdateRequest` does not accept one, as the README established 2026-12-07); the comment now says what the code checks, that no slug was set in the same update
- Removed the unused `HasFactory` trait from `Poem`: there is no `PoemFactory` (`database/factories` holds only `UserFactory.php`) and nothing calls `Poem::factory()`, so the trait was dead weight; the README already documents "no poem factory"
- Removed a trailing-whitespace-only line inside `Poem::generateUniqueSlug()` (pint hygiene, no code change)
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations, the 10 Blade views, 9 `app/` PHP files, 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 with PHPUnit 11.5.3, and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`; no repo-relevant work shipped since 2026-12-07, so no user-facing change today beyond the fixes above. Note: today's push will trigger another Vercel deploy attempt; the result still needs checking with Saurav's Vercel access, and there is still no live site.

## 2026-12-07
- Fixed the public feed cards shipping the full poem body: `poems/poem-card.blade.php` rendered the entire body and relied on `line-clamp-5` to hide the rest visually, so every feed page carried every poem in full in the HTML — the card now uses the model's `excerpt` accessor (160 chars), which was built for previews/cards and previously used only by My Poems
- Added a `word_count` accessor to `Poem`: the show view computed the count inline (`str_word_count(strip_tags($poem->body))`) while the reading-time accessor computed the same value separately — both now use the one accessor, so the count is worked out once per page
- README: corrected the slug claim — a title edit regenerates the slug, but the "unless the slug was changed manually" caveat implied a manual option that does not exist (no slug field in the edit form, `PoemUpdateRequest` does not accept one); the line now says so
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, `AUTHENTICATION_GUIDE.md` still matches the code (remember-me checkbox and the `Route::has('password.request')`-guarded "Forgot your password?" link both confirmed in the login view), the 10 Blade views, 9 `app/` PHP files, 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11.5.3, and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`; no repo-relevant work shipped since 2026-12-06, so no user-facing change today beyond the fixes above. Note: today's push will trigger another Vercel deploy attempt; the result still needs checking with Saurav's Vercel access, and there is still no live site.

## 2026-12-06
- Fixed the success flash being silently dropped: store/update redirect to `poems.show` and register/logout redirect to `poems.index`, but neither view rendered `session('success')` — only `poems.my` did — so "saved as a draft", "Poem updated", "Registration successful", and "logged out" were never seen; both pages now show the same green banner `poems.my` already uses
- Fixed a draft bypass: `PoemStoreRequest` accepted `is_published` and `store()` mass-assigned the validated input, so a crafted POST to `/poems` with `is_published=1` published immediately, contradicting the create form (no Publish checkbox), the auth guide, and the "saved as a draft" flash — new poems now always save as drafts; publishing via the edit form is unchanged
- Fixed `Poem::generateUniqueSlug()` saving an empty slug when a title slugifies to nothing (a title of only symbols, or with no ASCII transliteration), which broke slug-based URLs — it now falls back to `poem` as the base, with the existing uniqueness loop suffixing on collision
- Fixed the poem-card `<time datetime>` value: it rendered the raw timestamp (`2026-12-06 10:00:00`), which is not a valid HTML datetime — it now uses `toIso8601String()`; the visible text stays as `diffForHumans()`
- Fixed the My Poems avatar URL: the user name was interpolated raw into the ui-avatars query string, so a name containing `&`, `?`, or `#` would split the query and request the wrong avatar — the name is now `urlencode()`d
- `AUTHENTICATION_GUIDE.md`: documents that there is no password-reset flow — no `password.request` route exists, so the login form's "Forgot your password?" link never renders and a forgotten password has no self-service recovery yet
- README: the routes and Tests sections now record re-verification 2026-12-06
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the 10 Blade views and 9 `app/` PHP files are unchanged, the 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11.5.3, and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`; no repo-relevant work shipped since 2026-12-05, so no user-facing change today beyond the fixes above. Note: today's push will trigger another Vercel deploy attempt; the result still needs checking with Saurav's Vercel access, and there is still no live site.

## 2026-12-05
- Fixed the public poem feed: `poems/index.blade.php` included `poems.components.poem-card`, a view that does not exist (the partial is `poems/poem-card.blade.php`), so `/poems` threw a "View not found" error whenever a published poem existed
- Fixed `poems/create.blade.php`: the `<form>` and the outer page `<div>` were never closed (the matching edit view closes both)
- Removed the dead `href="#"` link on the author name in `poems/poem-card.blade.php` — there is no author profile route, so the name is now plain styled text
- README: the Deployment section now records that the 2026-12-04 deploy for `a67cb1c` also failed and that both Vercel project addresses return 404 as of 2026-12-04 — there is no live version of the site at all, correcting the earlier "still serving the previous version" note; the Vercel build logs still need checking with Saurav's Vercel access

## 2026-12-04
- README: `composer run dev` now says what it actually does — it starts four processes (server, queue listener, pail log tail, Vite), not just the web server; `php artisan serve` alone is the server-only option
- README: new Deployment section — both Vercel production deploys failed 2026-12-03 for the changelog-only commit `07911df`, so the failure is not from that change; the live site still serves the previous version, and the Vercel build logs need checking with Saurav's Vercel access
- README: the Tests section now notes `composer run test` (clears the config cache, then runs the suite) for use after `.env`/config changes, and the routes and Tests sections now record re-verification 2026-12-04
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the 10 Blade views and 9 `app/` PHP files are unchanged, the 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11.5.3 (3 runtime + 7 dev dependencies), and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`; no repo-relevant work shipped since 2026-11-24, so no user-facing change today

## 2026-12-03
- README: the routes and Tests sections now record re-verification 2026-12-03
- `.env.example`: documents the database-backed session/cache/queue table env vars (`SESSION_TABLE`, `DB_CACHE_TABLE`, `DB_CACHE_LOCK_TABLE`, `DB_QUEUE_TABLE`) — config reads all four but the example listed none; the commented values match the tables the 2026-11-18 migration creates
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the 10 Blade views and 9 `app/` PHP files are unchanged, the 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11.5.3, and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`; no repo-relevant work shipped since 2026-11-24, so no user-facing change today

## 2026-11-24
- README: the routes and Tests sections now record re-verification 2026-11-24
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the 10 Blade views and 9 `app/` PHP files are unchanged, the 3 migrations and 10 config files still match the README, `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11.5.3, and the suite is still only the two scaffold `ExampleTest`s plus the shared `TestCase.php`

## 2026-11-22
- README: the Tests section now records the PHPUnit pin (`phpunit/phpunit` ^11.5.3) and the re-verification date 2026-11-22
- Re-verified: the suite is still only the two scaffold `ExampleTest`s (one Feature, one Unit) plus the shared `TestCase.php`; the 9 `app/` PHP files, 10 Blade views, 3 migrations, 10 config files, and the 17 `Route::` declarations in `routes/web.php` are all unchanged from the 2026-11-20 check

## 2026-11-20
- README: the structure table now records the routes row as re-verified 2026-11-20
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the 10 Blade views and 9 `app/` PHP files are unchanged, the 3 migrations and 10 config files still match the README, and `composer.json` still pins Laravel 12 on PHP 8.2 with PHPUnit 11 as the README states
- Re-verified `AUTHENTICATION_GUIDE.md` against the code: the route tables list all 15 registrations, `GET /home` really does redirect to the feed (`redirect()->route('poems.index')`), unpublished drafts still 404 for everyone except the author, registration still requires `min:8` passwords, login still regenerates the session ID, logout still invalidates the session and regenerates the CSRF token, and the login form still carries the remember-me checkbox

## 2026-11-19
- README: the structure table now lists all 3 migrations, including yesterday's `create_sessions_cache_and_jobs_tables` — it still said 2
- `AUTHENTICATION_GUIDE.md`: the route table now lists the two standalone home routes from `routes/web.php` — `GET /` (welcome page) and `GET /home` (redirect to the feed) — which it previously omitted
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the 10 Blade views and 9 `app/` PHP files are unchanged, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states

## 2026-11-18
- Added the missing `sessions`, `cache`/`cache_locks`, `jobs`, `job_batches`, and `failed_jobs` tables migration: `.env.example` defaults to database session, cache, and queue drivers, but the only migrations created `users` and `poems`, so a fresh `php artisan migrate` left login broken (no `sessions` table) and the dev queue listener broken (no `jobs` table)
- Replaced the fabricated welcome-page stats ("1,240+ poems shared", "3,800+ verses read today") with honest feature highlights: publishing, private drafts, and browsing the public feed
- README now documents the `composer run setup` one-command shortcut (install, key, migrate, frontend build) and notes that `migrate` creates the sessions, cache, and jobs tables

## 2026-11-17
- Fixed a Todo-template leftover: `package.json` had no `name` field and `package-lock.json` still said `Todolist` — both now say `kavyasetu`, matching the composer package `saurav73/kavyasetu`
- Fixed a misleading step in `AUTHENTICATION_GUIDE.md`: new poems save as drafts and the create form has no Publish checkbox, so publishing only happens via the edit form — the try-it-locally steps now say that instead of implying a new poem lands on the public feed
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the register validation still requires a password minimum of 8 chars, the 10 Blade views and 9 `app/` PHP files are unchanged, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states


## 2026-11-16
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the register validation still requires a password minimum of 8 chars, the 10 Blade views and 9 `app/` PHP files are unchanged, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states


## 2026-11-15
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the register validation still requires a password minimum of 8 chars, the 10 Blade views and 9 `app/` PHP files are unchanged, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states


## 2026-11-14
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the register validation still requires a password minimum of 8 chars, the 10 Blade views and 9 `app/` PHP files are unchanged, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states



## 2026-11-13
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the register validation still requires a password minimum of 8 chars, the 10 Blade views and 9 `app/` PHP files are unchanged, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states

## 2026-11-12
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the register validation still requires a password minimum of 8 chars, the 10 Blade views and 9 `app/` PHP files are unchanged, the remember-me login option still works (`Auth::attempt` with the `remember` flag), the `Poem` model still uses soft deletes and regenerates slugs on title change, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states

## 2026-11-11
- `AUTHENTICATION_GUIDE.md`: added the missing Public routes table — `GET /poems` (feed, 12 per page) and `GET /poems/{slug}` (read a published poem) — the guide previously listed only the guest and logged-in tables, so the two routes anyone can use without an account were documented only in prose
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups) with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the register validation still requires a password minimum of 8 chars, the 10 Blade views and 9 `app/` PHP files are unchanged, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states

## 2026-11-10
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, the register validation still requires a password minimum of 8 chars, the 10 Blade views and 9 `app/` PHP files are unchanged, and `composer.json` still pins Laravel 12 on PHP 8.2 as the README states

## 2026-11-09
- Removed the dead `resources/views/poems/global.blade.php` — a leftover "Global Tasks" page from a task-manager scaffold that linked to `tasks.index` / `tasks.global` routes which do not exist, and which no route or view referenced; README view count corrected (11 -> 10 Blade views, `poems/` 7 -> 6)
- `routes/web.php`: file header now names all four route sections in order, including the two standalone home routes (`/` welcome, `/home` redirect) it previously skipped over as "three groups"
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, and the password minimum in the register validation is still 8 chars as the auth guide states

## 2026-11-08
- `AUTHENTICATION_GUIDE.md`: the logged-in routes table now includes `GET /my-poems` (the personal dashboard, 10 per page), which the guide previously omitted
- Re-verified: `routes/web.php` still holds 17 `Route::` declarations with 13 named routes, the feed still uses `simplePaginate(12)` and My poems `simplePaginate(10)`, and the slug-regenerates-on-title-change rule still holds in `Poem::booted()`

## 2026-11-07
- README: structure table now documents `database/factories/` + `database/seeders/` (scaffold `UserFactory` + `DatabaseSeeder` creating one test user; no poem factory or seeder yet), counted from `database/`
- Re-verified: the public feed still paginates 12 per page and My poems 10 per page (`simplePaginate(12)` / `simplePaginate(10)` in `PoemController`), and slug regeneration on title change still holds in `Poem`

## 2026-11-06
- README: structure table now lists the composer dependencies (3 runtime + 7 dev), counted from `composer.json`
- Re-verified: routes/web.php still holds 17 Route:: declarations, and the 2 migrations + 11 Blade views from the structure table are unchanged

## 2026-11-05
- README: structure table now breaks down the routes (15 registrations: 9 GET, 4 POST, 1 PUT, 1 DELETE, inside 2 middleware groups, 13 named), counted from `routes/web.php`
- Re-verified: routes/web.php still holds 17 Route:: declarations, and the 2 migrations + 11 Blade views from the structure table are unchanged

## 2026-11-04
- README: structure table now lists the 10 `config/` files, counted from `config/`
- Re-verified: routes/web.php still holds 17 Route:: declarations, and the 2 migrations + 11 Blade views from the structure table are unchanged

## 2026-11-03
- README: structure table now states the app/ PHP total (9 files: 3 controllers, 2 form requests, 2 models, 1 policy, 1 provider), counted from app/
- Re-verified: routes/web.php still holds 17 Route:: declarations, and the 2 migrations + 11 Blade views from the structure table are unchanged

## 2026-11-02
- README: Tests section now documents the tests/ tree (2 ExampleTests + the shared TestCase.php base class), counted from tests/
- Re-verified: routes/web.php still holds 17 Route:: declarations, and the 2 migrations + 11 Blade views from the structure table are unchanged

## 2026-11-01
- README: structure table now lists the 2 migrations and the 11 Blade views by group, counted from the sources
- Re-verified: routes/web.php still holds 17 Route:: declarations

## 2026-10-31
- README: structure table now lists app/Models/User.php and states routes/web.php holds 17 Route:: declarations, counted from the sources
- Re-verified: PoemController still hides drafts from non-authors with a 404, and only the author can edit or delete

## 2026-10-30
- README: feed bullets now note both lists use simple pagination (simplePaginate(12) public, simplePaginate(10) personal), so readers know there are no numbered page links
- Re-verified: PoemController still hides drafts from non-authors with a 404, and only the author can edit or delete

## 2026-10-29
- README: documented slug regeneration - editing a poem's title regenerates its slug unless the slug was changed manually (Poem model updating hook)
- Re-verified pagination and slugs: public feed `simplePaginate(12)`, My Poems `simplePaginate(10)`, SoftDeletes trait on the Poem model

## 2026-10-28
- README: noted the test runner - the scaffold ExampleTests run on PHPUnit 11 (composer.json requires ^11.5.3)
- Re-verified pagination and slugs: public feed `simplePaginate(12)`, My Poems `simplePaginate(10)`, slugs auto-generated from titles

## 2026-10-27
- README: pinned PHP to 8.2 (composer.json requires ^8.2) and documented the test suite honestly - currently only the Laravel scaffold ExampleTests, no app-specific tests yet

## 2026-10-26
- README: pinned the framework to Laravel 12, matching `laravel/framework: ^12.0` in `composer.json`
- Re-verified the setup guide against `.env.example`: `DB_CONNECTION=mysql` and `DB_DATABASE=kavyasetu` match the documented MySQL defaults

## 2026-10-25
- README: documented that My Poems paginates 10 per page (`PoemController::myPoems` uses `simplePaginate(10)`), distinct from the public feed's 12
- Re-verified the authentication guide's claims against `AuthController`: remember-me is passed to `Auth::attempt`, login regenerates the session, logout invalidates it and regenerates the CSRF token — docs accurate

## 2026-10-24
- Re-verified README feature claims against `PoemController`: public feed is `simplePaginate(12)` as documented, draft visibility returns 404 for non-authors, publish/unpublish flows through `PoemUpdateRequest`'s `is_published` boolean; `AUTHENTICATION_GUIDE.md` route tables still match `routes/web.php` — no changes needed

## 2026-10-23
- Re-verified `AUTHENTICATION_GUIDE.md` against `routes/web.php`: all 15 routes (guest auth, poem CRUD, publish flow, `/my-poems`) documented accurately; `.env.example` MySQL defaults match the README setup guide — no doc changes needed


## 2026-10-22
- Removed the unused `Illuminate\Http\Request` import from `PoemController` (no method type-hints it; form requests carry the validation) — small hygiene fix

## 2026-10-21
- Fixed stale wording in `AUTHENTICATION_GUIDE.md`: the `POST /poems` row and the local-try steps said the create flow "publishes" a poem, but `PoemController@store` saves drafts — both now say the poem is saved as a draft; the `PUT /poems/{slug}` row notes the form's Publish checkbox as the real publish path
- Added the missing class-level docblock on `AppServiceProvider`, completing the class-docblock pass across models, controllers, form requests, and the poem policy

## 2026-10-20
- Fixed misleading create-flow copy: the create form's "Publish Poem" button and the "has been published" flash message implied new poems go live, but `PoemController@store` saves drafts (`is_published` defaults to false; publishing happens via the edit-form checkbox) — button now reads "Save Poem", flash says "saved as a draft"

## 2026-10-19
- README setup now notes that the `kavyasetu` MySQL database must exist before `php artisan migrate` runs
- Added a file-level docblock to `routes/web.php` describing the three route groups and why the authenticated routes must be registered before the public generic ones

## 2026-10-17
- Added class-level PHPDoc blocks to `Controller`, `PoemController`, and `AuthController`
- Added class-level PHPDoc blocks to `PoemStoreRequest` and `PoemUpdateRequest` (notes that `authorize()` returns true because auth is enforced by route middleware and ownership by `PoemPolicy`)
- Added class-level PHPDoc blocks to the `Poem` and `User` models
- Removed spurious `user_id` from `User` fillable (the users table has no such column; `user_id` lives on the poems table)
- Extended the README project-structure table with `Controller.php`, `app/Http/Requests/`, and `app/Policies/PoemPolicy.php`

## 2026-10-15
- Removed dead commented-out like/comment relationship stubs from `Poem` and `User` models
- Added docblock to `Poem::booted()` describing the auto slug generation hooks

## 2026-10-13
- Fixed `.env.example` leftovers from the original Todo-app template (`APP_NAME`, `DB_DATABASE`)
- Removed orphaned `TaskController` (unrouted, referenced the nonexistent `Task` model)
- Unified branding: `Poetry Haven` → `KavyaSetu` in layouts, auth views, welcome page, and the registration success message
- Documented the "Remember me" login option and session handling in `AUTHENTICATION_GUIDE.md`
- Added docblocks to `PoemPolicy` describing the author-only ownership rules

## 2026-10-11
- Rewrote stock Laravel README into a KavyaSetu project README
- Rewrote the template `AUTHENTICATION_GUIDE` (was for a Todo app) for KavyaSetu's auth
- Set `composer.json` project name/description (`saurav73/kavyasetu`)
- Added PHPDoc blocks to `PoemController` actions
- Added CHANGELOG covering the February 2026 build history

## 2026-02-13
- Defined the poem ownership policy and slug-based routing (`Define basic policy and the slug`)
- Adjusted the poem flow through the system (`change in the flow of the system`)

## 2026-02-09
- Laravel project setup for the Poem Sharing App (`Laravel Project setup for Poem Sharing App`)
- Initial setup fixes plus poem functionality: create/store poems, public feed (`fixing the initial setup and adding poem functionality`)

# Changelog

All notable changes to this project are documented here, grouped by release. Versions
correspond to the `version` value in `config/app.php` (also shown in the site footer and at
[`/changelog`](resources/views/home/changelog.blade.php), which carries a softer,
end-user-facing rewrite of the same releases). This file instead follows the commit
history directly, so entries are more technical. Format loosely follows
[Keep a Changelog](https://keepachangelog.com/); dates are UTC commit dates.

## [1.1.41] - 2026-12-29

### Added
- Maintenance switch in `.env`: `MAINTENANCE_MODE=true` (optional `MAINTENANCE_MESSAGE`)
  answers every request, admins and the API included, with a standalone 503 page
  (`BlockDuringMaintenance`, `resources/views/maintenance.blade.php`). Run
  `php artisan config:cache` after changing `.env`.
- While it is on, the `public/storage` link is removed so uploaded images are blocked too, and
  restored when it is turned off (`PublicStorageLink`). `php artisan maintenance:sync`
  applies this right away. `phpunit.xml` forces it off in tests.

## [1.1.40] - 2026-12-29

### Fix
- Media moves preserve existing directory permissions. This fixes HTTP 500 errors
  when PHP-FPM can write to a shared public directory but cannot change its mode.
  Relocation errors now distinguish destination conflicts, directory creation failures
  and failed renames. No migration or automatic visibility change is involved.

## [1.1.39] - 2026-12-29

### Fix
- Private media links now end in `/view` so Nginx forwards them to Laravel for
  owner authorization instead of looking for static files. Refresh cached routes
  and configuration when deploying. No file migration is needed for this fix.

## [1.1.38] - 2026-12-29

### Profiles
- Split the owner's published posts into Public and Private tabs with separate counts.
  The gallery defaults to Public and keeps the selected visibility when sorting or
  loading more posts. Visitors see only public posts. Drafts remain separate.

## [1.1.37] - 2026-12-29

### Admin API
- `PATCH /api/admin/images/{slug}` accepts an optional boolean `is_private` and returns
  the saved value. Privacy changes move files just as they do in the post editor.
  Omitting the field preserves privacy. The draft or published state stays unchanged.

## [1.1.36] - 2026-12-29

### Privacy
- Making a post private moves images, thumbnails, extra pages, videos and previews
  outside public storage. The server returns 404 for the old URLs and checks ownership
  on private requests. Publishing again restores the original static URLs.
- Run `php artisan images:protect-private` after deployment for existing private posts.
  See the README for storage permissions and cache considerations. Previously cached
  copies may remain available until they expire.

## [1.1.35] - 2026-12-23

### Performance
- Added an `(image_id, is_bot, created_at)` index on `image_view_events`. Per-post view
  counts on the stats page (all-time top posts and the top 10 of the range) scanned the whole
  table once per post; with 300k events the page went from about 8.8 s to 0.3 s.

## [1.1.34] - 2026-12-23

### Added
- Stats page: a "Top 10 posts" panel under the trend chart that follows the chosen range
  (today, 7, 30, 90 days, year). Posts are ranked by view events in the range, with the
  people/bot split and the likes and comments received in the same range
  (`GalleryActivityService::topPostsSince`).

## [1.1.33] - 2026-12-23

### Changed
- Upload page (`/profile/upload`) reworked: "New post" heading; fields grouped into Files,
  Details, Accessibility and search, Credits (two columns) and Audience sections
  (`$sectioned` in `partials/image-form`, Private moved to `partials/image-form-private`);
  the form now wraps a sticky side panel with the preview, a live "Ready to post?" checklist
  and the Publish / Save draft buttons (`upload-page.js`).
- Leaving the upload page with unsaved work asks for confirmation; Ctrl/Cmd + Enter publishes.
- Alt text callout replaced by the short hint; empty "Suggested:" tag row hidden
  (`.tag-suggestions[hidden]`). Edit forms are unchanged.

## [1.1.32] - 2026-12-23

### Changed
- Stats page: "Views" now includes bots, each bar stacked people (base) and bots (lighter, on
  top) with a legend, both numbers in the tooltip, a people/bots line under the total and
  People and Bots columns in the table. The separate "Bot views" tab is gone
  (`metric=bot_views` falls back to Views).
- "Your most viewed posts" shows how many views of each post came from people and from bots
  (`Image::viewEvents()` relation, `withCount` on `is_bot`).

## [1.1.31] - 2026-12-23

### Added
- `image_view_events.is_bot` (migration `2026_12_23_100000`): recorded on each post view from
  `UserAgentParser::isBot`, with an empty user agent counted as a bot; null means unknown.
- `php artisan view-events:classify`: backfills `is_bot` on older views by pairing each one
  with a `site_visits` row for the same post up to 10 seconds earlier, one day at a time.
  Views without a matching visit (e.g. from the engagement commands) stay unknown.

### Changed
- Stats page: "Views" counts people only; new "Bot views" metric (chart, table column);
  a note gives the views without browser details; the all-time panel splits views into
  people and bots.

## [1.1.30] - 2026-12-22

### Removed
- Upload form no longer shows a `confirm()` prompt when alt text is empty
  (`image-upload.js`); alt text stays optional.

## [1.1.29] - 2026-12-22

### Changed
- Desktop header: the avatar opens an account menu (`site-account-menu.js`) listing the
  profile, bookmarks, likes, journal, drafts, stats, missing info, edit profile, admin
  dashboard and log out, with arrow/Home/End/Escape keys and outside-click closing. The
  separate profile link and Logout button are hidden on desktop.
- `/` focuses the desktop search field (hint shown in the field); skip-to-content link;
  `aria-current` on the active sort tab; theme toggle labelled "Switch to light/dark mode".
- Sticky subheader gets an `is-stuck` shadow after the masthead scrolls away.
- Phone menu closes on Escape (focus returns to the toggle) or a tap outside.

## [1.1.28] - 2026-12-22

### Changed
- Site header on screens wider than 768px, in the style of the newer pages:
  a shorter masthead with the tagline beside the logo; a sticky bar with a
  soft search field (icon inside), underlined nav tabs, an outlined
  "+ Upload" button (icon only below 1100px), ghost theme and notification
  buttons, a round avatar and a quiet Logout. The bar's links take their own
  width and the search field shrinks first. Phone header and menu unchanged.

## [1.1.27] - 2026-12-22

### Changed
- FurAffinity artist links use a paw-print icon
  (`public/images/platforms/furaffinity.png`), drawn through a CSS mask in
  the text colour so it works in light and dark mode. `PlatformIcons` image
  entries may be marked `'mask'`. `ArtistApiTest`

## [1.1.26] - 2026-12-22

### Added
- SubscribeStar link for artists (`artists.subscribestar_url`, migration):
  admin artist forms, artists API (read and PATCH), images API
  `artist_links`, and shown after Patreon on artist and post pages. Its icon
  is SubscribeStar's own logo as an image
  (`public/images/platforms/subscribestar.png`); `PlatformIcons` entries may
  now carry an image instead of a path. `ArtistApiTest`

## [1.1.25] - 2026-12-22

### Added
- `POST /api/admin/journals` takes an optional `created_at` to backfill an
  entry: any date PHP reads, stored in UTC, not in the future and not before
  the member joined. `JournalApiTest`

## [1.1.24] - 2026-12-22

### Added
- Admin API for journals: `GET /api/admin/journals` (newest first, 50 per
  page; filters `username`, `date` as YYYY-MM-DD in UTC, `search` in titles),
  `GET /api/admin/journals/{id}` and `DELETE /api/admin/journals/{id}`.
  Deleting is permanent and is logged as "Journal entry deleted" in the
  activity log. `JournalApiTest`

## [1.1.23] - 2026-12-22

### Changed
- Gallery cards and layout are back to 1.1.17: wide posts are shown one column
  wide at their own shape, with no cropping, two-column span or full-image
  `srcset`. Undoes 1.1.18 to 1.1.22.

## [1.1.22] - 2026-12-22

### Fixed
- Blurry wide posts in the gallery: wide cards (spanned, or cropped and
  zoomed) offer the full image next to the 600px thumbnail (`srcset`), and
  `gallery.js` sets `sizes` to the width the image is really drawn at, so the
  browser loads the full image only when the screen needs it. Not for videos
  or GIFs. `HomePageTest`

## [1.1.21] - 2026-12-22

### Changed
- Gallery: posts at least 3:2 (was 2:1) may span two columns. `HomePageTest`

## [1.1.20] - 2026-12-22

### Changed
- Gallery: posts at least twice as wide as tall span two columns when that
  leaves little empty space, sized to the image plus what the caption needs.
  `gallery.js` now positions every card on one grid instead of filling
  separate column elements, so cards also follow the page's order for screen
  readers. The no-JS layout is unchanged. Other wide posts keep the cropped
  single-column card from 1.1.19.

## [1.1.19] - 2026-12-22

### Changed
- Gallery cards for images wider than 4:3 are cropped from the middle to fill
  the card (`object-fit: cover`) instead of sitting over a blurred copy. Each
  card's height is between 4:3 and 4:5, taken from the post's id, so it is
  the same on every load. `HomePageTest`

## [1.1.18] - 2026-12-22

### Fixed
- Gallery cards for images wider than 4:3 are at least 4:3: the whole image
  sits at the top over a blurred copy of itself, so the title, credit and
  counts no longer run off the top of short cards. Column balancing uses the
  card's shape. `HomePageTest`

## [1.1.17] - 2026-12-21

### Fixed
- Every script and stylesheet address carries the file's modification time
  (`?v=`). Browsers cache them for 30 days, so returning visitors kept running
  old scripts after a release. `VersionedAssetsTest`

## [1.1.16] - 2026-12-21

### Added
- `images.meta_description` (migration, up to 160 characters): on the upload
  and edit forms, and in the admin API (`GET` and `PATCH
  /api/admin/images/{slug}`). Used for the meta, Open Graph and JSON-LD
  descriptions; when blank, the automatic description is used as before.
- Missing info tab: "No meta description" filter. The post-upload checklist
  includes it too.
- Profile Stats tab: Today, one bar per hour (UTC).
- `PostSeoTest`

### Changed
- Post page titles name the kind of work (from the tags) and the artist, e.g.
  "Title: Transformation Comic by Artist — HeartLovePics". The theme is
  shortened, then dropped, when the title would pass 70 characters.

## [1.1.15] - 2026-12-21

### Added
- Profile Stats tab: 7 days, 30 days, 90 days and Year (last 12 months, one
  bar per month). A note under the views chart says when the view history
  starts if the range reaches further back.

### Changed
- `view-events:prune` keeps view events for 400 days by default instead of
  30, so the longer ranges have data.

## [1.1.14] - 2026-12-21

### Added
- `php artisan engagement:spread-views [backup]`: spreads post views from
  about 250 down in their order before `engagement:reset`, read from the
  backup made before it (`storage/app/private/before-reset.sqlite` by
  default). At most four posts per number, except at the lowest numbers when
  too many posts really had few views; no post goes above its real count.
  Previews by default; `--force` applies it. `SpreadViewsTest`

## [1.1.13] - 2026-12-21

### Added
- `php artisan engagement:reset`: scales post views down to at most 100
  (order kept, posts under 10 untouched), deletes the likes added by
  `engagement:seed-random` and clears the view history. Member and guest
  likes stay. Previews by default; `--force` applies it. Back up the database
  first. `ResetEngagementTest`

## [1.1.12] - 2026-12-21

### Changed
- Profile Stats tab redesigned: a daily chart for the last 30 days (views,
  likes, comments or posts) with dates, a scale and the best day, a table of
  daily numbers, the five most viewed posts, and all-time totals with
  per-post averages. `StatsPageTest`

### Fixed
- Drafts no longer count as new posts in the daily figures on the Stats tab.

## [1.1.11] - 2026-12-21

Run `php artisan optimize:clear` when deploying: a cached config keeps the
old database setting.

### Fixed
- Simultaneous requests could fail with a 500 ("database is locked") in the
  rate limiter. SQLite transactions now use `IMMEDIATE` mode and queue
  (needs PHP 8.4+).
- Admin API: requests without a valid token get a 401 even for unknown ids,
  which used to answer 404. `AdminApiTokenTest`

## [1.1.10] - 2026-12-21

### Added
- Admin API for comments: `GET /api/admin/comments` (50 per page; `search`,
  `image`, `username` and `type=top|replies` filters), `GET`, `PATCH` (`body`)
  and `DELETE /api/admin/comments/{id}` (replies go too), and
  `POST /api/admin/images/{id or slug}/comments` (`username`, `body`,
  optional `parent_id`). Same limits and notifications as the public form.
  `CommentApiTest`
- Activity log: comments posted, edited and deleted through the API, shown as
  "Admin API".

### Changed
- Comment posting lives in `CommentService`, shared by the form and the API.

## [1.1.9] - 2026-12-19

### Added
- Featured, the homepage's new default feed: a mix of posts that changes
  daily (midnight UTC), with at most two posts per artist on each page while
  enough artists remain.
- `/latest`, the newest-first feed that used to be the homepage, also listed
  in the sitemap.

### Changed
- "Latest" links point to `/latest`. Featured pages after the first are
  `noindex`.
- On phones, the "Show 18+" switch sits beside the feed title.

## [1.1.8] - 2026-12-19

Run `php artisan migrate` when deploying this release.

### Added
- Indexes on `comments.image_id` and `images.created_at`. Feeds sorted by
  newest no longer compute every post's counts to show 20 of them.

### Fixed
- `ExampleTest` sets up the test database.

## [1.1.7] - 2026-12-19

Run `php artisan migrate` when deploying this release.

### Changed
- Homepage runs 10 queries instead of 16 for a guest: the unused popular
  tags query is gone, posts are counted once, and `SiteSettingsService`
  loads all settings together.
- Masthead figures and top artists are cached for 5 minutes
  (`home.masthead`, plain values).

### Added
- Indexes on `images.artist_name` and `image_tag.tag_id`.

### Fixed
- The public post total on the homepage counted private posts.

## [1.1.6] - 2026-12-19

### Added
- `/sitemap-journals.xml`, linked from the sitemap index.
- Video details (`video:video`) in the posts sitemap for playable videos.
- `lastmod` on each sitemap in the index, except the fixed pages list.
- Feature tests for the sitemaps and `robots.txt`.

### Changed
- The users sitemap lists only profiles with a public post or a journal
  entry, dated by the latest of account edit, public post and journal entry.

## [1.1.5] - 2026-12-19

### Changed
- Tags, Artists and Parodies pages redesigned on one shared template
  (`partials/browse-index`): masthead card, A-Z groups or a ranked list,
  jump-to-letter links and a client-side filter
  (`public/js/browse-filter.js`). Replaces the `tags-index` cards/styles.
- Search page header (`partials/search-header`) uses the same card, with a
  search form when there is no query or no result.
- Admin missing-info list has a post ID column.

### Added
- Search page links to tags, artists and parodies whose name matches the
  query (`HomeController::searchMatches()`), with avatars and covers.

### Fixed
- Missing-info pagination used Laravel's unstyled Tailwind links; it now
  uses `partials/gallery-pagination`.
- "Tagged posts" on the Tags page counted a post once per tag.

## [1.1.4] - 2026-12-17

### Changed
- Sign-in and create-account pages redesigned as a split card: a collage
  of the most viewed safe-for-work posts with the pitch and site figures
  (`App\Support\AuthShowcase`, cached 10 min as plain values), and the
  form. Show/hide password (`partials/password-field`,
  `public/js/password-toggle.js`), field hints, and errors shown once under
  their field (`partials.flash` takes `hideFieldErrors`).

### Added
- `GET /register/check-username` (guest, `throttle:interactions`) for a
  live availability check on sign-up, using the register rules. "Suggest
  one" now re-runs the check.

## [1.1.3] - 2026-12-17

### Changed
- Upload success page (`users/images/success`) redesigned: two-column card
  with a large preview (page strip, "N pages" / video / NSFW / private
  badges, the video's gallery loop when ready), status (published, private,
  video converting or failed), a copyable post link, artist / parody / tags,
  and a "Help people find it" checklist from `SeoGaps::missingFor` whose
  gaps link to the matching edit-form field. Fixes the off-centre thumbnail.
  Old `.upload-success*` CSS replaced by `.upload-done*`.

## [1.1.2] - 2026-12-17

### Changed
- Artist links show brand logos (Simple Icons 16.41.0, CC0) in each
  brand's colour, X following the text colour: artist page masthead, post
  page "Support the artist" card (replacing the coloured dot) and the admin
  artists list. Platforms, labels, colours and paths live in
  `App\Support\PlatformIcons`; `linksFor($artist)` replaces the three
  hand-written link lists; icon partial `partials/platform-icon`.

## [1.1.1] - 2026-12-17

### Added
- Artist X and Pixiv links (`artists.x_url`, `artists.pixiv_url`): admin
  add/edit forms and list chips, the admin artist API (`PATCH`/`GET
  /api/admin/artists/{name}`) and image API artist object, the artist page
  masthead and the post page "Support the artist" card (Pixiv blue; X
  follows the text colour so it shows in both themes).

## [1.1.0] - 2026-12-16

### Changed
- Post page creator card shows the post count next to the role
  ("Original artist · 14 posts", or the uploader's public posts), from the
  cached `ArtistFigures` / `ProfileFigures`. On phones under 480px the count
  takes its own line.

## [1.0.63] - 2026-12-16

### Changed
- Gallery video loops: up to 10 play at once on desktop (was 3); touch and
  narrow screens still play 1.

## [1.0.62] - 2026-12-16

### Added
- Gallery video loops. After conversion, `ProcessVideo` cuts the first
  5 seconds into a silent 480px H.264 clip (`videos/previews/`, new
  `images.video_preview_path`); a failed clip is logged and the post still
  goes live. `public/js/video-previews.js` plays at most 3 visible clips on
  desktop (1 on touch/narrow screens), nearest the middle of the screen,
  plus the hovered card; never on blurred adult cards, with reduced motion
  or data saver. Clips load only when picked (no src until then).
- `php artisan videos:previews [--force]` backfills loops for existing
  videos. `images:prune-trashed` deletes them with the post.

## [1.0.61] - 2026-12-16

### Changed
- Video uploads may now be up to 100 MB (`VideoService::MAX_KILOBYTES`
  102400), with matching validation message, form hint and client-side
  check. Servers need PHP `upload_max_filesize` >= 100M, `post_max_size`
  above it, and nginx `client_max_body_size` to match.

## [1.0.60] - 2026-12-16

### Changed
- New favicon (heart in a square frame), redrawn as SVG and re-rendered to
  `favicon.ico` (16/32/48), the 16 and 32 px PNGs, `favicon-512.png` and
  `apple-touch-icon.png`. Favicon links now carry a `?v=filemtime` so
  browsers pick up the change.

## [1.0.59] - 2026-12-16

### Added
- Google Tag Manager container (`GTM-5FNWM4FV`) on public pages via
  `partials/google-tag-manager`. Loaded only in production, never on admin
  routes or for signed-in admins. The ID lives in
  `services.google_tag_manager.id` (env `GTM_ID`; empty disables it).

### Changed
- Privacy policy now discloses Google Analytics and its cookies, with an
  opt-out link; "Last updated" moved to December 16, 2026.

## [1.0.58] - 2026-12-16

### Fixed
- Video conversion failed with "Permission denied" when the scheduled queue
  worker runs as a different server user than the website: the original
  upload was saved owner-only on the private disk. It is now saved readable
  (0644) in a staging folder the worker can also clean up (0777;
  `storage/app/private/video-uploads`, outside the web root, emptied as
  videos finish). `VideoUploadTest`

## [1.0.57] - 2026-12-16

### Changed
- Artist pages: the header now uses the profile masthead. Banner strip of
  the artist's five most-viewed posts (adult posts only for visitors who
  opted in; hue wash fallback), round avatar, "Artist · First post" line,
  profile links as buttons, "Edit artist" for admins, description clamped
  with Read more, and Posts / Views / Likes figures.
  `App\Support\ArtistFigures` (cached 5 minutes; caches plain values only).
- Popular / related tags on tag, artist and parody pages: small caps
  heading with an "All tags" link and a rule, and chips that show how many
  posts on the page use each tag.

## [1.0.56] - 2026-12-16

### Added
- Video posts. The upload form takes either images or one video (MP4, MOV,
  WebM, MKV, M4V; max 50 MB). A poster frame is stored as the post's image
  (`file_path`/`thumbnail_path`) so galleries, sharing previews and the
  sitemap work unchanged. `App\Jobs\ProcessVideo` transcodes to H.264/AAC MP4
  (max 1920px, faststart, metadata stripped) and deletes the original.
  Requires ffmpeg/ffprobe on the server. New columns on `images`:
  `media_type`, `video_path`, `video_source_path`, `video_status`,
  `video_duration`. `VideoUploadTest`
- Post page: video player that autoplays muted and loops, with controls;
  NSFW videos stay blurred and paused until the 18+ opt-in. Shows a
  "Preparing the video" state while converting. `og:video` tags for SFW
  videos.
- Gallery cards: centred play badge and "Video · m:ss" for video posts.
- Scheduler: `queue:work --stop-when-empty` every minute (no overlap,
  hidden from the cron log) to run background jobs.
- Admin API: `GET /api/admin/artists/{name}`; `PATCH` now also accepts
  `description` (HTML, sanitized; empty clears it) and `name` (rename,
  unique; posts crediting the old name follow). Responses include
  description, avatar URL, post count and page URL. `ArtistApiTest`
- Admin API image responses include `media_type`, `video_url`,
  `video_status` and `video_duration`.

### Changed
- Video posts can't get images added on edit (form and server).
- Files rejected by PHP's upload limit now get a clear error naming the file
  and the limit instead of "Please select an image"; the upload form checks
  the server limit before sending. `App\Support\ServerUploadLimit`
- `app.css` and the upload/NSFW scripts are cache-busted by file modified
  time instead of the app version.

### Fixed
- Permanently pruned posts also delete their video files.

## [1.0.55] - 2026-12-16

### Added
- Admin API: `PATCH /api/admin/images/{slug}` accepts `title` (HTML and
  extra whitespace stripped, max 255). A changed title regenerates the slug
  like the admin edit form (unique, numbered on clashes); the old URL then
  404s. The response returns the new `slug`. `ImageApiTest`

## [1.0.54] - 2026-12-16

### Changed
- `uploads` rate limit (uploads, post edits, profile saves): admins are no
  longer limited; members get 10 per minute and 200 per hour (was a shared
  30 per hour, which blocked normal batch uploading)

## [1.0.53] - 2026-12-16

### Security
- Stored XSS: JSON-LD blocks (post page, homepage, tag/artist/parody pages)
  were printed with `JSON_UNESCAPED_SLASHES`, so a post title containing
  `</script>` could inject a script for every visitor. All now add
  `JSON_HEX_TAG | JSON_HEX_AMP`
- Rate limiting (AppServiceProvider): sign-in on `/login` and
  `/admin/login` (5/min per username+IP, 20/min per IP, shared), register
  (10/h), comments/shouts/journal posts (10/min), uploads and profile/post
  edits (30/h), likes/bookmarks/follows/collections/preferences (60/min),
  admin API (120/min)
- `SecurityHeaders` middleware on every response: `X-Frame-Options` +
  `frame-ancestors 'self'` (clickjacking), `nosniff`, `Referrer-Policy`,
  `Permissions-Policy`, HSTS over HTTPS
- Changing the password requires the current password
- `SecurityTest`

## [1.0.52] - 2026-12-16

### Added
- Admin API: `PATCH /api/admin/journals/{id}` edits an entry's `title`
  and/or `body` (only the fields sent change; body sanitised as on create).
  401 without the token, 404 for an unknown id, 422 for an empty request,
  an empty or too-long title, or a body with no text after sanitising.
  Create and edit now both return `updated_at` as well

## [1.0.51] - 2026-12-16

### Changed
- Journal entry page (`journals/show`) redesigned, full width: panel with
  "Journal entry" eyebrow, large title, byline (avatar, author, date,
  reading time, edited date), owner Edit/Delete in the byline, reading
  typography for the body (headings, lists, quotes, links)
- Footer: "Written by" author card (posts and entry counts, Follow for
  signed-in visitors, View profile otherwise), Older / Newer entry links
  (`rel=prev/next`), and "More from @member's journal" (3 entries)
- Journal list rows extracted to `partials/journal-entry-row`, shared by
  the profile journal tab and the entry page
- Entry meta description uses the heading-free excerpt

## [1.0.50] - 2026-12-16

### Added
- Admin API: `POST /api/admin/journals` (admin API bearer token) posts a
  journal entry as any member: `username`, `title` (max 150), `body` HTML
  (max 10,000, sanitised like the member form). Refuses unknown or banned
  members and bodies with no text left after sanitising; returns 201 with
  the entry's id, title, body, username, url and created_at.
  `JournalApiTest`

## [1.0.49] - 2026-12-16

### Changed
- Profile header rebuilt as a masthead in the homepage panel style: banner,
  round avatar overlapping it, eyebrow (member since, follows), name and
  badges, Follow / Edit profile beside the name, figures (posts, views,
  likes received, followers; `App\Support\ProfileFigures`, cached 5 min)
  and a bio clamped to 3 lines with Read more (`profile-bio.js`)
- Profile section tabs are an underlined bar joined to the masthead;
  on phones they scroll sideways only, with the current tab brought into
  view and faded edges
- Profile posts: homepage toolbar (count, Latest / Most viewed / Most liked,
  18+ switch), 18+ bar, 20 per page with infinite scroll and responsive
  columns (was every post at once); cards credit the artist instead of
  repeating the member's name
- Journal tab: section header with entry count and New entry button, one
  panel of entries with a date block, title, opening heading as subtitle,
  2-line excerpt, reading time, "Edited" date, owner Edit link; latest entry
  highlighted; whole row clickable
- 18+ bar extracted to `partials/nsfw-gate` (homepage and profiles)

### Fixed
- Profile banners (member uploads, can be explicit) showed unblurred to
  visitors who had not turned adult content on; now blurred until they do
- Journal excerpts ran the opening heading into the first sentence and
  joined bullet points without punctuation (`Journal::excerpt`)

## [1.0.48] - 2026-12-16

### Added
- Admin-only "Missing info" tab on an admin's own profile
  (`/users/{user}/missing-info`): every post, by any author and including
  drafts and private posts, with no description, no alt text or no tags.
  Filters per gap with counts, unblurred thumbnails, an Edit link to the
  admin editor, and stacked cards on phones. Page is `noindex`; logic in
  `App\Support\SeoGaps`; `MissingInfoTabTest`

## [1.0.47] - 2026-12-16

### Fixed
- Phones: your own profile pages (six tabs) were 678px wide and scrolled
  sideways; `.user-profile-tabs` now wraps, with tighter tabs at ≤640px
- Pages without an H1 now promote their existing title: login, register,
  user profiles, journal entries, new/edit journal, notifications, 404 and
  500 (styles extended so they look unchanged); `.page-header > :not(h1, h2)`
  keeps the title from being pushed right

## [1.0.46] - 2026-12-16

### Fixed
- Infinite scroll loads ahead: `gallery.js` now fetches the next page while
  the shortest column still has about two screens (min. 1200px) below the
  viewport, re-checks after each page so it never stalls, can't be skipped
  by fast scrolling, and waits 3s before retrying after a failed request
  (replaces the IntersectionObserver on a sentinel under the tallest column)

## [1.0.45] - 2026-12-16

### Added
- Homepage masthead (`partials/home-intro`) on the first page of Latest, Most
  viewed and Most liked: title + lead, post/artist/tag figures, a "Top
  artists" strip (avatars or name-coloured initials) and a slim 18+ bar
  with a "Show adult content" button (`[data-nsfw-enable]` in
  `nsfw-toggle.js`) that is hidden once the visitor opts in
- `partials/gallery-toolbar`: feed heading with post count, text sort tabs
  (Latest / Most viewed / Most liked) and a restyled 18+ switch, on every
  gallery page
- `tests/Feature/HomePageTest.php`

### Changed
- Gallery cards: image-first with an overlay caption (title, artist avatar
  and name, page count, "New" for posts under a week old) and always-visible
  views/likes/comments; Like/Save on hover; long strips cropped to 2:3
- `gallery.js` lays cards out into 4/3/2 columns by width, each into the
  shortest column, and re-lays out on resize
- Homepage title/description describe the site; card titles are H3 under
  the homepage H1
- Public "Last 24 hours / All time" stats bar removed from gallery pages
  (24-hour stats remain on the admin dashboard)

### Fixed
- Phones: infinite scroll only ever extended two of the four server-rendered
  columns, so posts in the other two showed up very late
- Link-preview (`og:image`) image could be an NSFW post on gallery pages;
  it and the default preview image are now always SFW
- Gallery bookmark buttons overflowed cards at tablet width
- Lightbox: no focus ring on the post image after closing a viewer opened
  with the mouse (keyboard users still get it); `lightbox.js` is now
  cache-busted by version

## [1.0.44] - 2026-12-15

### Added
- Lightbox zoom: click/tap the image to view it at full resolution (at
  least 2x the fitted size), anchored on the clicked point; drag to pan
  with a mouse, native scrolling on touch/trackpad. New zoom button
  (`aria-pressed`, "Zoom in"/"Zoom out") beside Close; Escape zooms out
  before closing; zoom resets on image change and close

## [1.0.43] - 2026-12-15

### Changed
- Post pages are side by side only: `data-image-layout="side_by_side"` is set
  on `<html>` server-side; the layout switch, its localStorage restore and
  `image-detail-layout.js` include are commented out (stacked CSS kept)
- Action bar: Like/Save/collections share one full-width row with stats on
  their own line below; the collections toggle is a square icon button
  ("Add to collection") and its menu opens right-aligned so it stays on screen

## [1.0.42] - 2026-12-15

### Changed
- Post page redesign: single `h1` heading block with a tag/parody eyebrow,
  "Posted by" meta line and a creator card (`partials/image-detail-byline`);
  side-by-side layout is now a sticky artwork column plus a reading sidebar,
  with full-width scrolling for tall comics (`is-tall`)
- Info card: Like/Save action bar with inline view/comment stats, "Support
  {artist}" card with platform buttons, parody chip, `#` tags, and a
  "Liked by" row with overlapping avatars (`partials/liked-by` removed)
- Comments extracted to `partials/image-comments` with a single composer
  box, per-comment avatars and an empty state
- Related sections reworked: eyebrow + avatar headings, "View all" links,
  4:5 overlay cards with artist avatars, swipeable rows on mobile

### Fixed
- NSFW thumbnails in related sections were shown unblurred to visitors
  without age confirmation / NSFW opt-in
- A post could appear in more than one related section; sections are now
  de-duplicated (artist → related → uploader)
- `HtmlSanitizer::toPlainText` joined paragraphs ("interest.Story:") in
  meta descriptions and excerpts
- Screen-reader fixes: main image alt kept in the full-size button label,
  units on view/comment counts, `aria-pressed` on gallery thumbnails;
  NSFW badge contrast; "Posted by :" typo
- Removed an unused liked-map query from `HomeController::show`
- Added `tests/Feature/ImageDetailPageTest.php`

## [1.0.41] - 2026-12-15

### Changed
- `HtmlSanitizer` no longer adds `rel="noopener noreferrer nofollow"` to
  internal links (site-relative paths, `#anchors`, and absolute URLs on the
  `app.url` host or its `www.` variant); external, protocol-relative
  (`//host`) and `/\host` links keep it. Lets tag links in post
  descriptions pass link equity
- Added `tests/Feature/HtmlSanitizerLinkTest.php`

## [1.0.40] - 2026-12-10

### Added
- Crawlable Previous/numbered/Next pagination links under every gallery
  (hidden by `gallery.js` once infinite scroll takes over); page 2+ gets
  its own title/description and `rel=prev/next`; past-the-end pages 404
- `<image:image>` entries in `sitemap-posts.xml` for each post's main and
  additional images
- Tag, artist and parody pages: image counts in titles, descriptions from
  the bio or related tags, a related-tags link row, and `CollectionPage` +
  `BreadcrumbList` JSON-LD
- Post pages: artist credited as JSON-LD `creator` (linked) with
  `creditText`, `keywords` and `BreadcrumbList`; `og:type=article` with
  `og:image` width/height/alt; alt text defaults to "Title by Artist"
- `<meta name="rating" content="adult">` site-wide
- `Image::seoDescription()` fallback ("Title by Artist on HeartLovePics.
  Tags: …") for meta/OG/JSON-LD descriptions

### Changed
- Tag URLs use a hyphenated slug (`/tags/big-tits`) from a new
  `tags.slug` column (migration backfills it); old name-based URLs 301
- NSFW posts are now included in the image sitemap and ImageObject
  structured data, marked `isFamilyFriendly: false`; OG/Twitter previews
  still never show NSFW images
- One `<h1>` per page: the site logo is a `div`, and the side-by-side
  layout's duplicate post title is a `p`
- `/random` and `/search` (both `noindex`) removed from `sitemap-pages.xml`

### Fixed
- Counting a view no longer bumps `images.updated_at`, which made the
  sitemap `<lastmod>` and JSON-LD `dateModified` always equal the last
  view time

## [1.0.39] - 2026-09-23

### Removed
- `engagement:seed-random` is no longer scheduled, so view, like and
  site-visit counts now only reflect real activity. The command is kept
  for manual use; existing synthetic data was left in place

## [1.0.38] - 2026-08-16

### Added
- Bot names for `meta-externalagent` ("Meta") and `serpstatbot` ("Serpstat")
  in the admin analytics UA parser (`ec5f912`)

### Changed
- Admin analytics default range changed from "All time" to 7 days —
  `buildCharts()`/`countDistinctVisitors()` pull every matching row into
  PHP, and an unbounded scan on every plain page load was the main
  remaining cause of slow loads (`ec5f912`)
- Reworded the v1.0.36 public changelog entry, which had named "admin
  analytics" directly — admin-only changes get a generic bullet by
  convention (`resources/views/home/changelog.blade.php`)

## [1.0.37] - 2026-08-16

### Added
- Bot-name donut chart in admin analytics (`e918c29`)

### Changed
- Admin analytics charts grid set to 5 per row; all donut charts now cap
  at top 5 slices + "Other" (was 8) (`e918c29`)
- Bot burst-detection scan capped to the last 24h (was scanning the full
  table on "All time"), with a matching `(ip_address, created_at)` index
  on `site_visits` (`20605ba`)

## [1.0.36] - 2026-08-14

### Fixed
- Bot name extraction in admin analytics: most crawlers announce as
  `Mozilla/5.0 (compatible; SomeBot/1.2; +url)`, which the old parser read
  as "Mozilla" (excluded) and fell back to a generic "Bot" label. Now pulls
  the real name from inside `compatible; ...` (`df7d257`)

### Added
- `user_agent` field in the admin analytics API response (`df7d257`)

## [1.0.35] - 2026-08-14

### Added
- Admin API route to list all site visits, 50 per page (`0741252`)

## [1.0.34] - 2026-08-14

### Changed
- Improved bot vs. human detection in admin analytics: modernized the user-agent
  signature list (AI crawlers, chat-app link-preview fetchers, security
  scanners, headless-browser/scripting tools), and added an IP request-burst
  heuristic (12+ page loads within 60 seconds) that catches automated traffic
  even when it spoofs a normal browser user agent. Applied consistently to
  the "active now" chip, range visitor counts, the bot/human donut chart, and
  the per-row badge in the visits table (`8a71411`)

## [1.0.33] - 2026-08-14

### Fixed
- `css/app.css` is now requested with a `?v=<site version>` query string on the
  main site, admin panel, and admin login page, so the long-lived
  `Cache-Control` header on static assets no longer serves a stale stylesheet
  after a release (`2c2fcb3`)

## [1.0.32] - 2026-08-13

### Added
- Artists, Parodies, and Terms pages to `sitemap-pages.xml` (`26b03b8`)

### Removed
- Public Contact page taken off the live site: `/contact` routes dropped (now
  404s), and its header, hamburger-menu, footer, and sitemap links removed.
  `PageController` and `contact.blade.php` are left in place in case the form
  comes back (`7d94778`)

## [1.0.31] - 2026-08-13

### Added
- Admin messages: Contacts tab, grouping past contact-form submissions by email
  with a message count per address (`bddc634`)
- Admin API route to update a parody's description (`fb6b4d7`)
- Date/Views/Likes sort buttons on the homepage gallery heading (`20d2ec3`)

### Changed
- Soft-deleted posts get their slug renamed to `<slug>-softdelete-<datetime>`,
  freeing the original up for reuse immediately instead of only after the trash
  is pruned; restoring a post reclaims the original slug if it's still free.
  Backfilled via migration for posts already in the trash (`d786a53`)
- Redesigned the Contact page into a two-column layout with a "Good to know"
  tips panel; consolidated the duplicated page-kicker CSS across
  legal/changelog/tags/contact pages into one shared rule (`3fd99e0`)

### Fixed
- Enlarged the mobile menu toggle and hid the now-duplicate header contact
  icon on mobile (`6bece46`)

## [1.0.30] - 2026-08-13

### Added
- Public Artists and Parodies browse pages (`/artists`, `/parodies`), sortable A–Z or by
  most posts — same layout as the existing Tags page (`b23d4ae`)

### Changed
- Parody cover images now crop to a 2:3 portrait (800×1200) instead of 9:16, in the
  admin uploader and on the public parody page (`b23d4ae`)

## [1.0.29] - 2026-08-13

### Added
- Admin API route to list tags together with their post IDs (`dee186f`)
- Admin API route to delete a tag (`863ffa3`)
- Admin API route to list all posts, 50 per page (`3f8574b`)
- Parody field on posts, with a linked gallery page listing every post sharing that
  parody (`f63fc69`)
- Parody field exposed in the admin image API (`b0d4748`)
- Parody admin CRUD — cover image, description, and a pending-review queue for
  free-text parody names not yet turned into a profile (`35aa7f5`)
- Parodies listed in the sitemap (`538c134`)

### Changed
- Parody covers are center-cropped to a 9:16 portrait and fill their container width
  (`538c134`)

### Documentation
- Documented artist pages, the contact inbox, admin analytics/configuration screens, and
  the `engagement:seed-random` / `cron-logs:prune` scheduled commands in the README (`20e3410`)
- Added this CHANGELOG.md, derived from git and version-bump history (`6209cfb`)

## [1.0.28] - 2026-08-12

### Changed
- Rewrote the homepage About section and footer copy; refreshed the Terms of Use and
  Privacy Policy to match current site behavior (`680aafb`)
- Bumped the all-time visit count range (10–20) added per run by the engagement-seeding
  cron job (`8d997f9`)

### Fixed
- Hid cron-triggered events by default in the admin activity log (`fce3b3e`)

## [1.0.27] - 2026-08-12

### Added
- User activity timeline in admin, split out into its own "Admin Activity" view (`200647b`)
- Bookmark activity surfaced in the admin timeline (`5ff7575`)

### Changed
- Admin activity timeline shows avatars and clearer guest labeling (`8b6833e`)
- Widened the second column in the admin activity grid (`13472a6`)
- Adjusted masonry card footer image-stats layout and vertical spacing (`2b33611`, `f46fc7a`)

Released via `938a770` ("Release v1.0.27 and update changelog").

## [1.0.26] - 2026-08-12

### Added
- User activity timeline added to admin, split out from Admin Activity (`200647b`)

## [1.0.25] - 2026-08-12

### Added
- Summary stats row on the admin analytics page (`c546822`)

### Changed
- Polished the mobile menu and homepage KPI bar (`341eb37`)
- Added long-lived `Cache-Control` headers for static assets (`99a5ea5`)

### Fixed
- Fixed a broken desktop header layout / duplicate search bar (`341eb37`)

## [1.0.24] - 2026-08-12

### Added
- Live active-visitor count and unanswered-message badges in the admin nav (`007004f`)

### Fixed
- Fixed duplicate cron log listeners (`cb0d914`)
- Capped synthetic seed likes at 1–2 total per run (`a751248`, `cb0d914`)

## [1.0.23] - 2026-08-11

### Added
- Admin cron log page and the scheduled engagement (`engagement:seed-random`) job (`a443f5a`)
- Full contact reply history stored and displayed in admin (`ebc743e`)

### Changed
- Switched contact-reply email delivery to PHP's native mailer and polished the reply
  email templates (`3784d71`)
- Forced the contact-reply `From` and `Return-Path` headers to the configured address (`99135cd`)

## [1.0.22] - 2026-08-11

### Added
- Contact page and admin email replies for contact messages (`1af0f68`)
- Contact form and an admin messages inbox with archive tabs (`94ab3cf`)

### Changed
- Show the unique-visitor total in the analytics range summary (`852d0bc`)

## [1.0.21] - 2026-08-11

### Added
- Country donut chart on the analytics page (`02eaa64`)
- "Made from scratch with love" footer credit line (`02eaa64`)

## [1.0.20] - 2026-08-11

### Changed
- Separated bots from guests in analytics visitor counts (`f92af7a`)
- Limited the public `/changelog` page to end-user-facing notes only (`7b31d8d`)

## [1.0.19] - 2026-08-11

### Added
- Unique users and guests shown in the analytics range summary (`19e812b`)

## [1.0.18] - 2026-08-11

### Added
- Active-visitor count on admin analytics (`ec4a6b6`)

## [1.0.17] - 2026-08-11

### Added
- Analytics donut charts and time-range filters (`0b8ddd9`)

## [1.0.16] - 2026-08-11

### Changed
- Expanded changelog bullets into individual entries and fixed tag text layout on the
  public changelog page (`ceac79e`)

## [1.0.15] - 2026-08-11

### Changed
- Polished the admin images grid; artist credits shown on admin image cards (`0b0264e`)

## [1.0.14] - 2026-08-11

### Changed
- Polished the admin dashboard, activity, users, and artists pages (`d019cee`)

## [1.0.13] - 2026-08-11

### Changed
- Enriched admin analytics and polished the admin UI (`a69cd04`)

## [1.0.12] - 2026-08-11

### Changed
- Clear follows and notifications when an admin deletes an empty user account (`0e4eda3`)

## [1.0.11] - 2026-08-11

### Added
- Admins can delete empty user accounts (`fe4853a`)

## [1.0.10] - 2026-08-11

### Added
- Description status shown on admin image cards (`126ed5e`)

## [1.0.9] - 2026-08-11

### Changed
- Tightened admin analytics table columns (`7dc1960`)

## [1.0.8] - 2026-08-11

### Added
- Admin visit analytics (`119c052`)

### Changed
- Aligned the tags page width with the site header (`119c052`)

## [1.0.7] - 2026-08-11

### Added
- Artist descriptions and a Visual/HTML description editor mode (`68d043b`)

### Changed
- Polished artist pages into a two-column layout (avatar/links/post count on the left,
  description on the right) (`68d043b`)

## [1.0.6] - 2026-08-11

### Added
- Artist post counts shown on gallery cards (`b16a2dc`)
- Admin API route to fetch full post details by ID or slug (`8959724`)

## [1.0.5] - 2026-08-11

### Added
- Artist avatars, shown next to artist credits on posts and on gallery cards (`6663ab1`)
- Gallery author/artist display toggles (site settings) (`6663ab1`)

## [1.0.4] - 2026-08-10

### Added
- Users can change their username from the profile edit page, with live availability
  checking (`fd0ea34`)

### Changed
- Restricted image uploads to admins (`c994021`)

## [1.0.3] - 2026-08-10

### Changed
- Redesigned the tags index, Privacy Policy, and Terms of Use pages (`75e7352`)
- Tags index gained A–Z grouping and ranked "most used" cards (`75e7352`)

## [1.0.2] - 2026-08-10

### Changed
- Redesigned the changelog page as a timeline with release cards and a current-version
  badge (`63773e4`)

## [1.0.1] - 2026-08-10

### Added
- Public `/changelog` page (`3c3a943`)
- Version number displayed in the site footer (`3c3a943`)

## [1.0.0] - 2026-08-10

### Added
- Initial commit (`abe54cc`)

# NOVA Portfolio & Studio CMS

Laravel 12 portfolio with a session-authenticated administrator panel. The former store application and its routes, controllers, models, views, jobs, validation, seeders, migrations, and tests have been removed.

## Implemented features

- Navy, white, and purple responsive studio website: sticky navigation, mobile menu, hero, about, animated counters, six managed services, filterable portfolio, contact form, and footer.
- Database-backed published project listings and slug-based case studies with SEO/Open Graph metadata, galleries, and related projects. Draft URLs return 404; protected previews include noindex and private/no-store headers.
- Administrator login, remember me, throttling, role checks, POST logout, and password changes.
- Dashboard with seven live database metrics, recent projects, and recent enquiries.
- Project create/edit/delete, automatic unique slugs, publication controls, featured flag, search, category/status filters, and pagination.
- Thumbnail/gallery uploads, previews, gallery removal, replacement/deletion cleanup, and formatting controls with server-side HTML sanitization.
- Category and service management with search, ordering, visibility, pagination, and protection against deleting a category used by projects.
- Website content/settings, logo/favicon/hero/about uploads, social links, SEO defaults, and cached settings invalidated after changes.
- Contact validation, AJAX submission/loading/error states, throttling, stored enquiries, read/unread controls, search, and deletion.
- Five published fictional projects, one draft, five categories, six services, and original SVG demo mockups. Demonstration metrics and outcomes are explicitly labeled.

## Stack and architecture

PHP 8.2+, Laravel 12, Blade, Eloquent, MySQL-compatible migrations, Bootstrap 5.3, Bootstrap Icons, AOS, native JavaScript/fetch, Vite, and PHPUnit 11. The existing local SQLite database is retained. MySQL is supported through Laravel configuration; it was not integration-tested in this environment.

```text
app/Http/Controllers/PortfolioController.php   Public pages and contact submission
app/Http/Controllers/Admin/                   Authentication and CMS controllers
app/Http/Middleware/EnsureAdministrator.php   Administrator authorization
app/Http/Requests/Portfolio*                  CMS validation
app/Http/Requests/ContactMessageRequest.php   Contact validation
app/Models/                                  Eloquent domain models
app/Services/PortfolioProjectService.php      Slugs, sanitization, transactions, cleanup
app/Services/PortfolioImageService.php        Laravel public-disk image storage
app/Exceptions/PortfolioWriteException.php    Safe write-failure responses
config/portfolio.php                         Admin environment variables and CMS fields
resources/views/layouts/                      Public and admin layouts
resources/views/portfolio/                    Home, project cards, case studies
resources/views/admin/                        Dashboard, authentication, CRUD, inbox
public/assets/                               Custom CSS and JavaScript
public/images/                               Original SVG fallback/mockup source
scripts/copy-frontend-assets.mjs              Local Bootstrap, icon, and AOS asset copy
routes/web.php                               Public and admin portfolio routes
database/migrations/                         Laravel infrastructure and portfolio schema
database/seeders/PortfolioSeeder.php          Non-overwriting demonstration seeder
tests/Feature/PortfolioTest.php               Portfolio feature/security tests
```

## Database relationships

`users` has many `projects`; `categories` has many `projects`; `projects` belongs to its user and category and has many `project_images`. Removing a user sets the project owner to null; category deletion is restricted; project image rows cascade on deletion. Services, settings, and contact messages are independent tables. Historical tables in an existing database are not dropped by removing application code; fresh installations create only the portfolio and Laravel infrastructure tables.

New tables: `categories`, `projects`, `project_images`, `services`, `settings`, `contact_messages`. Users gain an indexed `role` column defaulting to `user`. Slugs and setting keys have unique constraints. Foreign keys, publication status, enquiry read state/email, and project ordering have indexes. Project technologies are JSON; publication timestamps are nullable.

## Installation and Windows XAMPP

Requirements: PHP 8.2+ with PDO SQLite for tests, PDO MySQL for MySQL hosting, OpenSSL, mbstring, fileinfo, DOM/XML; Composer 2; Node.js 20.19+ or 22.12+; npm; Git. GD is optional: upload tests use real PNG fixtures without requiring GD.

From PowerShell in `C:\xampp\htdocs\assessmentTask`:

```powershell
composer install
# On a NEW installation only; preserve the existing .env in this workspace.
Copy-Item .env.example .env
php artisan key:generate
npm.cmd install
npm.cmd run build
```

The build copies Bootstrap, Bootstrap Icons, and AOS into `public/vendor` and builds Vite resources into `public/build`. Deploy both directories along with `public/assets`. Generated dependencies are ignored in Git. Google Fonts is optional; system sans-serif fonts remain usable offline.

For a new MySQL database, create an empty database (for example `nova_portfolio`) and configure:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nova_portfolio
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
```

The existing workspace uses SQLite at `mini_task`; changing DB_CONNECTION does not migrate its data into MySQL. Back up databases first. Never use migrate:fresh, reset, or destructive seeding on an existing user database.

Set the administrator fields in your local, ignored `.env` before running the portfolio seeder:

```dotenv
DEMO_ADMIN_NAME="Portfolio Administrator"
DEMO_ADMIN_EMAIL=your-admin@example.com
DEMO_ADMIN_PASSWORD=c9U2BhtCTlH2M0t4EpEr/Y530tavo+XG
```

Use at least 12 characters, preferably a password-manager-generated value. The seeder creates an administrator only if the email is new, and never overwrites an existing account or promotes an existing ordinary user. Use Change password in the CMS for an existing administrator.

```powershell
php artisan config:clear
php artisan migrate
php artisan db:seed --class=PortfolioSeeder
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

`php artisan db:seed` and the dedicated PortfolioSeeder both seed portfolio content only. Seeders preserve existing portfolio records using firstOrCreate.

Current workspace: an initial SQLite backup was saved under ignored/private `storage/app/private/database-backups/`, the additive migration was applied, demo content was seeded, and the storage link was created. A randomly generated local demo administrator was created with email `admin@example.com`. Its password is in `DEMO_ADMIN_PASSWORD` in the ignored `.env`; it is not printed in documentation or committed. Change it through the CMS after signing in.

Local URL after starting Artisan: http://127.0.0.1:8000
Admin login: http://127.0.0.1:8000/admin/login

For Apache/XAMPP configure a VirtualHost with DocumentRoot `C:/xampp/htdocs/assessmentTask/public`, enable mod_rewrite and AllowOverride All, and restart Apache. Never expose the project root. The default `http://localhost/assessmentTask/public/` URL returned 404 on the current Apache configuration; the Artisan URLs were verified successfully.

### Storage alternatives

Uploads use `storage/app/public/portfolio`, with only relative paths persisted. On Windows, storage:link may require Developer Mode or appropriate symbolic-link privileges. Where symlinks are prohibited, configure the public disk root in `config/filesystems.php` to a dedicated `public/storage` directory, keep its URL at `/storage`, and move only public media there. Never copy `.env`, application code, or private storage into the document root. Disable script execution for that upload directory at the host level.

## Application workflow

1. Sign in at `/admin/login` with an administrator role account.
2. Create a category, then a project; edit case study content, upload images, and save as draft.
3. Use Preview to inspect a draft behind authentication.
4. Publish from the project form or listing. It appears immediately in the public listing and its own case study URL.
5. Unpublish to hide it and return 404 publicly; delete to remove its images and records.
6. Update services and website settings to change the public site without editing templates.
7. Visitors submit enquiries; administrators review and manage them in the inbox.

The rich text toolbar wraps selected text with permitted HTML formatting. It is a lightweight formatting editor, not a WYSIWYG document editor. Only paragraphs, breaks, headings, lists, strong/emphasis, and blockquotes survive server-side sanitization; all attributes are removed. Service details and contact messages are escaped plain text.

## Validation and security

Every admin route uses session authentication plus administrator-role middleware. Laravel protects web mutations with CSRF. Passwords use Laravel hashing; login regenerates sessions; logout invalidates sessions and regenerates CSRF tokens. Role is not mass assignable. There is no public registration.

Login is limited by normalized email/IP and an additional route throttle; contact submission is limited to five requests per minute per IP. URLs must use HTTP/HTTPS. Uploads validate image content/MIME, extension, and 2 MB size; gallery requests allow at most 12 images. Unique generated upload names prevent trusting user filenames. Storage write/database failures clean newly written files and show a generic error; replaced files are removed only after persistence succeeds. Private exception details are logged rather than returned. Blade escapes user content; sanitized project HTML is the only deliberate raw rendering.

Database writes use Eloquent and parameterized queries. Lists use pagination, eager loading, and lazy image loading. Settings use a cached map with invalidation. Draft previews are private/no-store and excluded from indexing.

## Tests and verification

```powershell
php vendor/phpunit/phpunit/phpunit --testdox
npm.cmd run build
php artisan view:cache
```

Latest full run after legacy removal: **18 tests, 147 assertions, all passed**. Tests use isolated SQLite `:memory:` databases. They do not run destructive commands against the local application database.

Coverage includes admin login/logout, invalid credentials and throttling, guest/member rejection, project CRUD, unique slugs, publishing/unpublishing, public details and draft 404, secure preview, category CRUD/deletion protection, services visibility, image validation/replacement/removal, failure cleanup, sanitization, contact validation/rate limiting, enquiry management, settings cache invalidation, password changes, all CMS screens, and rejection of removed legacy routes.

HTTP smoke checks returned 200 for `/`, `/portfolio`, a published case study, `/admin/login`, custom CSS/JS, local Bootstrap, and a stored demo image using the Artisan server. Production assets built and all Blade templates compiled.

No browser automation tool is available in this session. Responsive rules cover 375, 768, 1024, and 1440 px, but actual browser visual/layout, contrast, keyboard, and mobile-menu verification remains manual. Do not treat HTTP or feature tests as visual verification.

## Production/cPanel deployment

1. Back up the database and uploaded media. Provision a MySQL database/user with least required privileges.
2. Install dependencies with `composer install --no-dev --optimize-autoloader`; build with `npm ci` then `npm run build` in CI or a build environment.
3. Upload application source, vendor, `public/build`, `public/vendor`, and custom public assets. Keep secrets, private storage, and source outside the public document root.
4. Set DocumentRoot to the Laravel `public` directory (or move only its contents into public_html and adjust index.php bootstrap paths).
5. Configure APP_ENV=production, APP_DEBUG=false, APP_URL to the HTTPS domain, the production database, and SESSION_SECURE_COOKIE=true. Set a fresh APP_KEY for a new installation; never rotate an existing key without assessing encrypted data/session impact. Do not commit `.env`.
6. Grant the PHP process write access to `storage` and `bootstrap/cache`; do not use world-writable permissions. Run `php artisan storage:link` or the documented media-only alternative.
7. Run `php artisan migrate --force`. Seed demo content only if wanted, with administrator credentials supplied through environment variables. Remove demo administrator provisioning values after setup.
8. Run `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`. Clear/rebuild caches after changing environment configuration. Force HTTPS at the web server and configure trusted proxies for the real deployment topology.
9. Verify login/logout, contact, draft protection, image uploads, publication changes, and live asset URLs. Configure backup retention and monitor logs.

No live hosting deployment or GitHub publication was performed.

## GitHub submission

Review `git status` and the diff, and select application source, migrations, tests, README files, and lockfiles explicitly. Do not stage the tracked `mini_task` SQLite file: it already had uncommitted changes before this work. `.env`, dependency folders, build output, uploaded images, and private backups must stay out of the submission. For future hygiene, decide separately whether to stop tracking the SQLite database; this update does not remove the existing tracked file.

Create your repository and remote, commit the selected files, push the chosen branch, and share the repository URL together with setup instructions and screenshots. No commits, pushes, or remote changes were made by this task.

## Screenshots and remaining verification

Screenshots have not been captured. Add public home, filtered portfolio, case study, admin dashboard, project editor, and mobile navigation screenshots after manual browser review at 375, 768, 1024, and 1440 px.

Remaining environment checks: MySQL integration, visual/accessibility/browser review, production hosting, and the current Apache VirtualHost configuration. Contact delivery stores enquiries only; it does not send email notifications. Demo content is fictional and must be replaced before presenting the portfolio as a real business.

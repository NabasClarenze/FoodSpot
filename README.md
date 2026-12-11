# FoodSpot

FoodSpot is a local food-vendor finder. The web application is built with Laravel 12, Blade, JavaScript, and MySQL. The Android project remains available in `android/`.

## Requirements

- PHP 8.2 or newer with `pdo_mysql`, `mbstring`, `openssl`, and `fileinfo`
- Composer
- MySQL 8 or MariaDB

For XAMPP, start Apache and MySQL. Point the Apache virtual host or document root at the repository's `public/` folder; do not serve the repository root.

## Setup

1. Copy `.env.example` to `.env`.
2. Set `APP_URL` and the database connection values in `.env`. The defaults use XAMPP's `foodspot` database, `root` user, and empty password. The previous `FOODSPOT_DB_HOST`, `FOODSPOT_DB_NAME`, `FOODSPOT_DB_USER`, and `FOODSPOT_DB_PASSWORD` environment variables are also supported.
3. Install PHP dependencies and generate the application key:

   ```sh
   composer install
   php artisan key:generate
   ```

4. Create the database if it does not exist, then create the tables:

   ```sh
   php artisan migrate
   ```

   Existing FoodSpot tables created from the old `database.sql` are detected and adopted without being dropped. Back up your database before upgrading.
   The moderation migration adds account/store status, report workflow, private evidence, notifications, and recovery fields to existing installations.
5. Visit `/setup-admin` to create the first administrator. This form is disabled after an admin account exists.
6. Visit `/` to find local vendors. Customers, community members, development team members, project advisers, food vendors, and administrators can sign in at `/user`; sign-in detects the account by email. Select an account type only when registering. Stakeholders open their role-specific `/dashboard`; customers and community members can browse vendors from that dashboard without leaving it. Vendors open their business dashboard, and admins open the admin dashboard after sign-in. The admin portal is not shown in public navigation.

To run locally without Apache, use `php artisan serve` and open the URL it prints. The PHP built-in server is for local development only.

## Features

- Customers search verified vendors and menu items, compare prices, view locations and hours, and save favorite vendors.
- Customers, community members, development team members, project advisers, and food vendors share one account sign-in and registration page with role-specific forms.
- Vendors manage their business details and menu, and submit changes for admin review.
- Admins verify or reject vendor listings and products, resolve community reports, and view system activity.
- The six admin overview cards open searchable, filterable, paginated vendor, product, report, and account management views; administrator-edited products return to review.
- Admins can search and filter the paginated account directory, edit or archive accounts, recover archived accounts and stores, and review account and moderation history. Account restrictions and store availability are separate.
- Admins can warn, disable, suspend, ban, or restore accounts; temporary suspensions are restored on the next account access or admin overview request after their end time.
- Authenticated users and vendors can report user accounts or vendor listings. Admins can triage reports, add private internal notes, and access submitted evidence; reporters receive in-app status notifications without seeing internal notes.
- The admin activity log records successful sign-ins, registrations, submissions, favorites, profile/menu changes, reviews, and sign-outs. It excludes page reads, chat messages, passwords, and private report contents.
- Community members submit reports and track their status.
- Development team accounts see aggregate metrics and privacy-safe, searchable record details through clickable activity cards.
- Project advisers review progress and submit recommendations.
- The FoodSpot assistant answers questions using public, verified vendor and menu data only.

The application uses server-side Laravel sessions, password hashing, CSRF protection for the API, server-side validation, and vendor ownership checks. Authenticated dashboard pages use role middleware, sensitive API actions enforce the corresponding account role, and login attempts are limited per account and IP. Logging out invalidates the session and rotates its CSRF tokens. Session cookies are HTTP-only and same-site; production defaults to secure cookies, so production deployments must use HTTPS.

Run the automated checks with `php artisan test`. Report evidence is stored on Laravel's private local disk and is only downloadable through the admin-protected evidence route.

## FoodSpot assistant

Create a new Groq API key and add it to the local `.env` file as `GROQ_API_KEY=...`. The default model is `openai/gpt-oss-120b`; set `GROQ_MODEL` to another active Groq model if needed. Never place provider keys in browser code or commit them. If configuration is cached, run `php artisan config:clear`.

The assistant sends the user's conversation and up to 12 verified vendor listings with verified menu items to Groq. It does not send account passwords, private vendor credentials, or community reports. The chat is rate-limited and requires the FoodSpot session CSRF token. Revoke any API key pasted into a chat or other shared channel and use a newly generated key.

On Windows/XAMPP, if PHP cannot verify the provider's certificate chain, configure `GROQ_CA_BUNDLE` with a local PEM bundle containing trusted certificate authorities. Do not disable TLS certificate verification, and keep machine-specific bundles out of source control.

## Android app

The independent Android project is under `android/`. Open that folder in Android Studio or run its included Gradle wrapper from there.

## Legacy database

`database.sql` is retained for existing installations and reference. For a fresh Laravel install, use `php artisan migrate` instead of importing that SQL file. Existing records remain in the database when Laravel adopts the matching legacy tables.

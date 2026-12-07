# SakaBudoy Mountain Resort

This Laravel 12 site uses Blade for pages, Alpine.js for the mobile menu, Vite for CSS and JavaScript, and MySQL (including XAMPP MariaDB) for booking requests.

## Run on Windows

From PowerShell in `C:\xampp\htdocs\sakabudoy-resort`, check that `(Get-Command php).Source` points to `C:\xampp\php\php.exe` or another compatible PHP installation. Use PHP 8.2 or newer and a Node version supported by Vite 7 (20.19+, 22.12+, or a newer supported release).

On a fresh checkout, run:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run build
```

For an existing checkout, keep your `.env` and application key. Run `composer install` and `npm run build`.

Start MySQL in XAMPP. To provision a fresh local database, open `C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -u root -p` as your local database administrator. Use your configured root password or press Enter if your local root password is empty. Then run the following SQL with your own local password in place of the example:

```sql
CREATE DATABASE sakabudoy_resort CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sakabudoy_app'@'127.0.0.1' IDENTIFIED BY 'replace-with-local-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON sakabudoy_resort.* TO 'sakabudoy_app'@'127.0.0.1';
```

Use `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=sakabudoy_resort`, `DB_USERNAME=sakabudoy_app`, and the matching `DB_PASSWORD` in `.env`. If a database account and schema are already configured, use those settings.

```powershell
php artisan config:clear
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000). For live asset updates, run `npm run dev` in a second terminal. If using Apache, point the site's document root to `C:\xampp\htdocs\sakabudoy-resort\public`.

### Google sign-in

For local staff testing while Google OAuth is unconfigured, run:

```powershell
php artisan resort:bootstrap-owner "owner@example.test" --local
```

Enter and confirm a password when prompted. Sign in at [the shared login page](http://127.0.0.1:8000/login) with those details. Under **Staff Access → Create a Local Manager**, the Owner can create a Manager with a separate email and password. This option is available with `APP_ENV=local`. Guest accounts use Google sign-in.

In Google Cloud, configure the OAuth consent screen and create an OAuth client of type **Web application**. Add `http://127.0.0.1:8000/auth/google/callback` under **Authorized redirect URIs**. If the consent screen is in Testing, add the Guest, Owner and Manager Google accounts as test users. Set these values in the local `.env`, then run `php artisan config:clear` and restart the local server if needed.

```dotenv
GOOGLE_CLIENT_ID=your-web-application-client-id
GOOGLE_CLIENT_SECRET=your-web-application-client-secret
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
```

Open the app at `127.0.0.1:8000` so the OAuth session cookie and the callback use the same host. Keep the client secret in `.env`.

### Try the booking flow

1. Open **Book Your Stay**, then **Browse Availability**. Visitors can check a time range without signing in.
2. Sign in with a Guest Google account. In **Availability**, pick a space and enter start and end times and party size. The detail page shows **Pending**, and **My Requests** lists that account’s submissions.
3. Sign in once with the prospective Owner’s verified Google account. On the server, run `php artisan resort:bootstrap-owner "owner@example.com"` with that exact account email. This command succeeds only for the first Owner.
4. Have the prospective Manager sign in with their own verified Google account. Open **Staff Access** as Owner and grant Manager access by entering the Manager’s email. Both staff roles can open [the staff dashboard](http://127.0.0.1:8000/staff). Staff Access is reserved for the Owner.

Server checks protect staff actions and keep each request private to its Guest. Requests use Asia/Manila times on forms and screens and UTC in the database. The database accepts a submission key only once per Guest. A retry returns the original request. A Pending request does not reserve a space.

### Staff reservations

For an existing local checkout, run `php artisan migrate` and `npm run build`. The migration keeps existing requests and adds a source field and staff activity history.

1. Sign in as the Owner or a Manager and open [Overview](http://127.0.0.1:8000/staff). The counts link to Pending requests, confirmed bookings that overlap the Philippine calendar day, and blocks currently in effect.
2. In [Bookings](http://127.0.0.1:8000/staff/bookings), use status tabs and filter by booking number, guest name, space, or booking date. A booking appears on a date if any of its window falls on that date. The URL keeps the selected filters for refresh and sharing. Use **Confirm** or **Decline** on a Pending request. Declining requires a confirmation step.
3. Use **Record Offline Reservation** for a Messenger, phone, or walk-in booking. Enter the guest's name, a way to contact them, the source, space, times and party size. The reservation is Confirmed as soon as it saves.
4. Open a Confirmed booking by its linked number. Use **Save New Times** to move it to a different window in the same space, or **Cancel Reservation** and confirm to release its slot. Staff Activity shows who acted and when, and records both windows for a reschedule.
5. On **Availability**, search an overlapping time to see the space excluded from the available results. A window starting exactly when a booking or block ends is available if the space has no other conflicts. Linked guests see the current status and times in **My Requests**.

Each staff change uses a transaction and locks the space row first. This lets one staff action check and write the schedule before the next can proceed. A conflict keeps the original booking and leaves the audit history intact.

### Preview guest confirmation emails locally

Online confirmations queue a guest email after the booking commits. The email uses the existing database queue on the dedicated `booking-mail` queue, even if the application's default queue is `sync`. Keep `MAIL_MAILER=log` in the local `.env` to preview without sending real mail, and set `APP_URL=http://127.0.0.1:8000` so the worker can generate the local My Requests link.

```powershell
php artisan config:clear
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Submit a test request as a Guest, then confirm it as an Owner or Manager. In another terminal, process one queued email and read the log:

```powershell
php artisan queue:work database --queue=booking-mail --once --tries=3
Get-Content storage/logs/laravel.log -Tail 120
```

For ongoing processing, run the worker without `--once`. Restart the worker after changing mail settings. Failed deliveries keep the booking Confirmed. Inspect failed jobs and retry an individual job after correcting the delivery issue:

```powershell
php artisan queue:work database --queue=booking-mail --tries=3
php artisan queue:failed
php artisan queue:retry <failed-job-uuid>
```

### Calendar blocks

From an existing checkout, run `php artisan migrate` and `npm run build`, then serve the app with `php artisan serve --host=127.0.0.1 --port=8000` if it is not already running.

1. Open **Calendar Blocks** and use the **Block Time** form. Select one space, enter a future window in Philippine time, and choose **Maintenance** or **Private Use**. The note is optional.
2. In **Availability**, the space and its blocked times appear under **Unavailable Windows**. A date search keeps that space out of the available results when the times overlap. The reason and note are visible in the staff interface.
3. In **Active Blocks**, choose **Release Block**. The window becomes available, and **Block History** retains the original block and who released it.

Blocks and confirmed bookings share the same space lock and overlap rule. Adding a block keeps existing Pending requests intact. An overlapping Pending request can be confirmed after the block is released if the window is still free.

### Owner and Manager pilot

1. Start MySQL in XAMPP. From the project folder, run `php artisan migrate`, `npm run build`, and `php artisan serve --host=127.0.0.1 --port=8000` if Laravel is not already running.
2. Sign in as Owner or Manager and open [Bookable Spaces](http://127.0.0.1:8000/staff/spaces). Add one record per independently reservable room, cottage, or event venue using the resort’s approved name and maximum party size. New spaces appear on public Availability. For command-line entry, use `php artisan resort:add-space "<approved name>" "<room, cottage, or event venue>" <approved capacity>`, replacing the placeholders with real values. Keep sample inventory in a disposable test database.
3. To take a space offline, review its remaining schedule in **Manage Space**. Staff must resolve any current or upcoming confirmed bookings and unreleased blocks before the Owner can deactivate it. Pending requests stay in **Bookings** for staff review. An inactive space can be reactivated from the same screen. A capacity reduction must still fit every confirmed party with time remaining.
4. Have the Manager sign in to [the staff dashboard](http://127.0.0.1:8000/staff) and check the Pending queue, Offline Reservation form, and Calendar Blocks. Only Owners can grant or revoke Manager access in Staff Access. Revoking access changes the account to Guest and keeps its activity history. The server denies staff access on the account’s next request, including from an existing signed-in session.
5. For a local rehearsal, use the existing local Owner and a separate local Manager account created in Staff Access. For a Google sign-in pilot, configure the OAuth values above and verify one Guest and both staff roles. The Google Owner bootstrap is for a database that has no Owner yet. If a pilot database already has a local Owner, keep using that account for the local rehearsal or arrange an Owner transition before using Google for the Owner role.

### Verify

`php artisan test` runs the feature tests with in-memory SQLite and simulated Google profiles. The scheduling race tests require MariaDB. To run them, create a disposable MariaDB database called `sakabudoy_booking_test_local` and grant the app user the same schema permissions shown above for that database. Then open a separate PowerShell session and run:

```powershell
$env:DB_CONNECTION = 'mysql'
$env:DB_DATABASE = 'sakabudoy_booking_test_local'
php artisan migrate
php artisan test --filter='BookingMilestoneTest|ReservationWorkflowTest|CalendarBlockTest|LocalStaffSignInTest|StaffDashboardTest|BookableSpaceManagementTest'
php artisan test --filter=ReservationConcurrencyTest
```

The booking feature tests rebuild the selected test database. The concurrency tests leave fixtures there for inspection and cover competing confirmations, a block versus confirmation, and deactivation versus confirmation. Close the test PowerShell session before using Artisan against the normal local database.

## Owner materials

The homepage and Gallery use resort photos from `public/images`. Update the logo, hero photo, and facility photos in `config/resort.php`. The overnight and function hall sections currently show captioned photos of the resort grounds while specific facility photos are pending.

The booking button opens Contact & Reservations. Directions use the resort’s written address until the owner supplies the exact map pin. Deposit holds, whole-resort bookings, and setup or cleanup buffers are later milestones.

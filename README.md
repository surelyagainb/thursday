# Victoria Backend

The backend for the Victoria, Oriental Mindoro community concern system.
It has **three sides**, and the same login page sends you to the right one:

- **Citizens** report community concerns (like flooding or garbage) and track them.
- **SB members** (Sangguniang Bayan staff) review the concerns, check the suggested ordinances, and manage the ordinance list.
- **Administrators** check the activity log and manage accounts.

Built with Laravel 13 and MySQL. The pages are plain server-made pages, so there is nothing extra to build or install for the frontend.

---

## 1. How to run it

You need PHP 8.3+, Composer, and MySQL (Laragon has all three). Composer resolves dependencies against PHP 8.3 so a newer local PHP version does not lock packages that Railway's PHP runtime cannot install.

1. Open a terminal inside this folder and install the packages:
   ```
   composer install
   ```
2. Make your settings file and the app key:
   ```
   copy .env.example .env
   php artisan key:generate
   ```
   (On Mac/Linux, use `cp` instead of `copy`.)
3. Create an empty MySQL database named `victoria_db`.
   Then open `.env` and check the `DB_USERNAME` and `DB_PASSWORD` lines match your MySQL. Set your Gmail SMTP values and `ADMIN_EMAIL` as explained in section 2 before continuing.
4. Create the tables and the first admin account:
   ```
   php artisan migrate:fresh --seed
   ```
5. Start the app:
   ```
   php artisan serve
   ```
6. Open http://127.0.0.1:8000

> If you already ran step 4 before and only pulled new code, run `php artisan migrate` instead.
> `migrate:fresh` **deletes everything** in the database first.

---

## 2. Email verification and recovery (Gmail OTP)

Signing in normally uses a password and does not require an OTP. Citizens first activate their imported account with a six-digit email code, then set a permanent password. SB members verify their email during registration and wait for an administrator to approve their account. Password recovery and certain account-contact changes also use email codes.

Citizens sign in with their registered email. SB members and administrators can sign in with their username, email, or mobile number. Every account needs an email address; mobile numbers are optional contact information. A code expires after 10 minutes, can be used once, and allows up to 5 incorrect attempts. A new code can be requested after 60 seconds.

Before running `php artisan migrate:fresh --seed`, set `ADMIN_EMAIL` in `.env` to an inbox you can access. The seeded administrator uses that email address; normal sign-in is by password, while the inbox is needed for recovery and system email. The starter password is `admin`; change it after the first sign in. If the database was already seeded, update the administrator's email through Admin > Accounts or set `ADMIN_EMAIL` and run `php artisan db:seed`; this updates the email without resetting an existing administrator password.

Email OTPs and temporary account passwords are sent through a Google Apps Script webhook. Deploy the script as a web app that executes as the Gmail owner and allows access to anyone.

1. Sign in to the Google account that should send system emails and create a project at https://script.google.com.
2. Add this handler to the script:

   ```javascript
   function doPost(e) {
     try {
       const payload = JSON.parse(e.postData.contents || '{}');
       const expectedSecret = PropertiesService.getScriptProperties().getProperty('WEBHOOK_SECRET');

       if (!expectedSecret || payload.secret !== expectedSecret) {
         return jsonResponse({ success: false, error: 'Unauthorized' });
       }

       if (!payload.to || !payload.subject || !payload.html) {
         return jsonResponse({ success: false, error: 'Missing email fields' });
       }

       GmailApp.sendEmail(
         payload.to,
         payload.subject,
         'Please view this message in an HTML-capable email client.',
         { htmlBody: payload.html, name: payload.fromName || 'Victoria' }
       );

       return jsonResponse({ success: true });
     } catch (error) {
       console.error(error);
       return jsonResponse({ success: false, error: 'Email send failed' });
     }
   }

   function jsonResponse(value) {
     return ContentService.createTextOutput(JSON.stringify(value))
       .setMimeType(ContentService.MimeType.JSON);
   }
   ```

3. In **Project Settings > Script Properties**, add `WEBHOOK_SECRET` with a long random value. Use the same value in Railway. Do not put the secret in the script source or commit it.
4. Choose **Deploy > New deployment > Web app**. Set **Execute as** to your account and **Who has access** to **Anyone**, authorize Gmail access, and copy the web app URL ending in `/exec`. If you change the script later, deploy a new version.

The script accepts a JSON `POST` containing `secret`, `to`, `subject`, `html`, and `fromName`. It must return JSON with `"success": true` only after `GmailApp.sendEmail` succeeds.

In Railway, add these under the service's **Variables**:

```env
GMAIL_WEBHOOK_URL=https://script.google.com/macros/s/your-deployment-id/exec
GMAIL_WEBHOOK_SECRET=the-same-long-random-secret
GMAIL_WEBHOOK_TIMEOUT=20
```

Railway redeploys when variables change. Keep the webhook secret private. The service's Nixpacks build clears Laravel's config cache; for local development, run `php artisan config:clear` after changing `.env`.

To test the configured webhook from the app environment, run `php artisan mail:test someone@example.com`. A successful command means the webhook confirmed delivery; check the recipient inbox and Spam folder. Other account emails that do not use OTPs still use the Laravel SMTP settings below.

```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-gmail@gmail.com
MAIL_PASSWORD="abcd efgh ijkl mnop"
MAIL_FROM_ADDRESS=your-gmail@gmail.com
MAIL_FROM_NAME="Victoria Admin"
```

While `APP_DEBUG=true`, login and registration pages show webhook setup hints. Full technical errors are written to `storage/logs/laravel.log`.

| What you see | What it means | Fix |
|---|---|---|
| "Google Apps Script email webhook is not configured" | The URL or shared secret is missing or invalid | Set a valid HTTPS Apps Script URL ending in `/exec` and the matching secret in Railway Variables |
| Webhook connection or timeout error | The app could not reach the endpoint | Check the URL, timeout, and that the web app allows access to anyone |
| Webhook failed or did not confirm success | The endpoint rejected the request or Gmail did not send | Confirm the shared secret matches; inspect Apps Script executions and Gmail sending limits |
| The page says "sent" but no email arrives | The code went to another address, for example the seeded admin's `ADMIN_EMAIL` | Check the address shown on the verify page, and the Spam folder |

The `email_otps` table stores only a hash of each code. Run the new migration with `php artisan migrate` after updating an existing database.

---

## 3. Accounts and logging in

| Who | How to get an account | Where you land after login |
|---|---|---|
| **Citizen** | Added to the Victoria masterlist by an administrator. Activate the account by email code and set a permanent password | My Dashboard (`/dashboard`) |
| **SB member** | Register at `/staff/register`, verify the email code, and wait for administrator approval. An administrator can also create one with `php artisan sb:create` | Staff area (`/staff`) |
| **Administrator** | Created by the seeder using the `ADMIN_EMAIL` value in `.env`; starter password: `admin` | Admin area (`/admin`) |

- Change the admin password right away (Admin > Password settings). Use at least 8 characters with letters, numbers, and a symbol. `admin` is only a starting password.
- Each side is closed to the others. If you open a page that belongs to another side, you are sent back to your own home page.
- Users cannot choose their own role. Citizens are provisioned from the municipal masterlist; SB-member accounts require approval unless created directly by an administrator.

**Creating a real SB member account** (run in the terminal, it asks for the password):
```
php artisan sb:create "Juan Dela Cruz" juan@example.com
```
The password needs at least 8 characters with letters, numbers, and a symbol. This command creates an active SB-member account directly; use the registration page for email verification and administrator approval.

---

## 4. What citizens can do

| Page | URL | What it does |
|---|---|---|
| My Dashboard | `/dashboard` | Shows how many concerns you sent and their status, plus your 5 newest |
| Submit a concern | `/concerns/create` | Step 1: fill in barangay, description, location, photo, categories |
| Review | `/concerns/review` | Step 2: check everything, tick the box, submit |
| Concern received | `/concerns/{reference}/confirmation` | Shows your reference number (like `VIC-2026-000001`) |
| Check status | `/status` | Look up a reference number and see the 4-stage tracker |

Good to know:
- You can only see **your own** concerns.
- **Search and filters** on the dashboard: type a word (reference, barangay, description) or pick a category (for example *Health / Sanitation* or *Waste Management*), a status, or a barangay. Press **Filter**; **Reset** clears it. Results show 10 per page.
- Your answers are kept between step 1 and step 2, so "Edit details" does not lose anything.
- Photos are saved privately (not public) in `storage/app/private`.
- Statuses on the dashboard:
  - **Under Review**: sent, not reviewed yet
  - **Reviewed**: staff reviewed it
  - **Resolved**: marked as resolved
- Concerns are analyzed and matched to eligible ordinances automatically after submission. The tracker shows the stages **Received**, **Analyzed**, **Matched** (when suggestions are found), and **Reviewed** after staff review. See section 7 for the matching rules.

---

## 5. What SB members can do

Sign in at `/login`. You land on the **Community overview**.

| Page | URL | What it does |
|---|---|---|
| Community overview | `/staff` | Totals, a map of Victoria with a pin per barangay, a chart by month and category, and a table per barangay. Filter by barangay, category and 3 or 6 months |
| Concerns | `/staff/concerns` | Every concern. Search, and filter by category, status and barangay |
| One concern | `/staff/concerns/{reference}` | The suggested ordinances (with a score bar), the concern next to the best-fitting section of the ordinance with the matching words highlighted, and the decision buttons |
| Recurring issues | `/staff/recurring` | Problems reported in the same barangay and category across multiple months. The default is 2 months and 1 report per month; administrators can adjust these thresholds in Settings |
| Ordinances | `/staff/ordinances` | The ordinance list (search, category, status). Add a new ordinance with its keywords. Open one to read its text |
| Barangay directory | `/staff/barangays` | Counts per barangay, and a page for each barangay with its concerns and ordinances |

**What you can do with a concern:**
- **Confirm match** or **Reject** the selected ordinance (with an optional note). You can change your mind later.
- **Reassign** it to another office, with a reason.
- If nothing was suggested: **Suggest new ordinance**, **Manually link ordinance**, or **Mark as unmatched**.
- Every action is written to the concern's activity log, and to History for the admin.
- Confirm, reject, link and unmatched all move the citizen's tracker to **Reviewed**.

**Statuses used on the staff pages:**
- **Needs review**: suggestions exist, no decision yet
- **Reviewed**: match confirmed (or an ordinance linked by hand)
- **Rejected** / **Unmatched**: staff decided so
- **No ordinance found**: the matching found nothing

**Good to know:**
- "Matched" on the overview means the matching found at least one ordinance and staff did not mark it unmatched.
- "Ordinances flagged" counts the ordinances that staff flagged from the recurring issues page.
- The map only has pins for the 8 barangays listed in `config/staff.php`. Add more coordinates there.
- The map and charts load from the internet (OpenStreetMap, Leaflet, Chart.js), so they need a connection.
- "Barangay officials" is an empty list for now. No official records are loaded.

---

## 6. What administrators can do

| Page | URL | What it does |
|---|---|---|
| Administration | `/admin` | Your account, your role, latest activity |
| Password settings | `/admin/password` | Change your password (8+ characters with letters, numbers, and a symbol). Other devices get signed out |
| Audit trail / History | `/admin/audit` | Last 30 days of events, with a CSV download |
| Accounts | `/admin/accounts` | Review accounts, edit account details, approve or decline SB-member registrations, activate/deactivate accounts, import citizens from CSV, and remove eligible accounts |
| Settings | `/admin/settings` | Set the minimum recurring months and reports per month |

What admins **cannot** do (on purpose):
- Change existing account roles, grant permissions, or create another administrator.
- Remove an administrator account.

The two log tabs:
- **Audit trail**: security things (password changed, account removed).
- **History**: everyday things (signed in, signed out, concern submitted, CSV exported).

---

## 7. Rule-based matching

This is the "brain" that suggests which ordinances fit a concern. It uses simple rules (no AI), so you can always explain *why* an ordinance was suggested. The SB member pages show these suggestions.

**The two rules** (numbers can be changed in `config/matching.php`):

| Rule | Points |
|---|---|
| 1. The concern's category is the same as the ordinance's category | +40 |
| 2. A keyword of the ordinance appears in the concern text (description + location) | +12 for each different keyword, up to 36 |

**Then:**
- Score under **24** = not suggested.
- **64 or more** = high confidence, **40 to 63** = medium, **24 to 39** = low.
- The best 5 are kept, highest score first.
- Only ordinances with the status **Active** are considered for matching. Other statuses, including Draft, are not suggested.
- The score bar on the staff page is the score as a percentage of the best possible score (76).
- Keywords also match word endings: `flood` finds "flooding", but `rain` does not find "train".

**Example:** the concern *"It floods because of garbage."* with categories *Waste Management* and *Flooding*:
- "Solid Waste Segregation and Collection": category match (40) + keyword "garbage" (12) = **52, medium**
- "Drainage and Canal Maintenance": category match (40) + keyword "flood" (12) = **52, medium**
- "Anti-Littering and Illegal Dumping": category match (40), no keywords = **40, medium**
- "Dengue Prevention and Community Sanitation": no category, no keywords = **0, not suggested**

**When it runs:**
- **Automatically** when a citizen submits a concern. The citizen's tracker then shows Analyzed, and Matched if something was found.
- When an SB member opens a concern that was never analyzed (for example one submitted before this was added).
- By hand: `php artisan concerns:match` (only concerns not analyzed yet) or `php artisan concerns:match --all` (again for every concern not reviewed yet). Concerns that staff already reviewed are never changed.

**Setting it up on an existing database:**
1. `php artisan migrate`
2. `php artisan db:seed` (seeds default data, sample ordinances, and the PDFs in the project-root `Ordinances/` folder)

**Ordinance PDFs:** the folder seeder copies each PDF from `Ordinances/` into private storage and creates a database record using the number in its filename. These imported records start as **Draft** with metadata pending verification, so they are not used for recommendations until their titles, categories, and keywords are verified. Keep the `Ordinances/` folder and its PDFs in the repository so a fresh clone can seed them. Running `php artisan db:seed --class=FolderOrdinanceSeeder` imports or refreshes the attached PDFs without overwriting existing ordinance metadata.

**Demo ordinances:** the 5 sample ordinances are named "Demo Ordinance No. ..." and use sample text, not official records. They remain available for testing alongside the imported PDF records. (The very first placeholders, DEMO-001 to DEMO-005, are removed by the seeder.)

---

## 8. Where things are (folder map)

| Folder / file | What is inside |
|---|---|
| `routes/web.php` | Every page address, and who is allowed to open it |
| `app/Http/Controllers/` | The code behind each page. `ConcernController` = citizen pages, `AuthController` = login, `RegisterController` = sign up |
| `app/Http/Controllers/Staff/` | The code behind the SB member pages |
| `app/Http/Controllers/Admin/` | The code behind the admin pages |
| `app/Http/Middleware/` | Checks that run before a page opens (is the account active? is this an admin?) |
| `app/Models/` | The database tables as code: `User`, `Concern`, `Ordinance`, `ConcernMatch`, `ConcernLog`, `IssueFlag`, `AuditLog`, `RolePermission` |
| `app/Services/AuditLogger.php` | Writes entries to the audit trail / history |
| `app/Services/OrdinanceMatcher.php` | The rule-based matching (section 6) |
| `app/Services/RecurringIssues.php` | Finds the recurring issues |
| `app/Console/Commands/` | `php artisan concerns:match` and `php artisan sb:create` |
| `database/migrations/` | Creates the tables (`users`, `concerns`, `audit_logs`, ...) |
| `database/seeders/` | Creates the first admin account |
| `config/concerns.php` | The barangay list and the concern categories |
| `config/matching.php` | The points and cut-offs for the matching rules |
| `config/staff.php` | Offices for reassigning, map pins, and the recurring-issue rule |
| `config/admin.php` | Role names and permission settings |
| `resources/views/` | The pages themselves (HTML). `admin/` = admin pages, `staff/` = SB member pages, `concerns/` = citizen pages, `auth/` = login and register |
| `public/css/`, `public/js/` | The styles (`admin.css`, `citizen.css`, `staff.css`) and a small script for the staff pages |

Every controller, model, and middleware has a short comment above each function explaining what it does.

---

## 9. Current limitations

- Deleting ordinances is not available. SB members can add and edit ordinances.
- Ordinances can be loaded from the project-root `Ordinances/` folder with the seeder; there is no general-purpose ordinance import page.
- There is no workflow that marks a concern as **Resolved** yet.
- Recurring-issue analysis is monthly; it does not calculate weekly/yearly recurrence or unique-resident counts.
- The barangay-officials list has no official records loaded.

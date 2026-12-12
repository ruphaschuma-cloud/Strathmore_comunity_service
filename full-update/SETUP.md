# Strathmore Community Service System (Laravel)

These files go on top of a fresh Laravel install. You need PHP 8.2+ and Composer.

## Install (once)
1. In a terminal, in the folder where you keep projects:
       composer create-project laravel/laravel community-service
2. Unzip this package INTO the `community-service` folder and choose "Replace" when asked
   (it replaces routes/web.php, app/Models/User.php, database/seeders/DatabaseSeeder.php, tests/Feature/ExampleTest.php).
3. Open `.env` and set:
       APP_TIMEZONE=Africa/Nairobi
4. Run:
       php artisan migrate:fresh --seed
       php artisan serve
5. Open http://127.0.0.1:8000

## Test accounts (password: test1234)
| Email | What it can do |
|---|---|
| test_admin@strathmore.edu | Staff + admin (periods, payments) |
| test_staff@strathmore.edu | Staff + payment reviewer |
| test_leader@strathmore.edu | Leads 3 activities |
| test_volunteer1@strathmore.edu | Active member, has a pending service record |
| test_volunteer2@strathmore.edu | Payment pending verification |
| test_volunteer3@strathmore.edu | Renewal required |

## Check it works
    php artisan test

## What is built (spec phases 1-4)
- Landing page, Activity of the Week, upcoming list
- Sign in / create account, three dashboards (volunteer, leader, staff), server-side role checks
- Annual membership: periods and fee (admin), payment reference + evidence, staff verification, reject with reason, no self-approval, repeat-safe approval, expiry computed from dates
- Activities: draft/publish/close/complete/archive/cancel with reasons, partners, leaders, requirements, public Copy link, return to the same activity after sign in, drafts return 404
- Registration: membership, status, deadline, capacity and duplicate checked in one locked transaction; staff allocation follows the same rules
- Attendance and verified hours from actual times (midnight-safe, overlap check), staff approve/return, approved vs pending hours shown separately, changes after approval need a reason
- Audit log and in-system notices

## Not built yet (next rounds)
Feedback (encrypted), leader reports, rating score, correction requests, recommendations, calendar grid view, waitlists, email reminders, recognition photos.

## Before production
- Replace the local sign-in with the approved university identity service (confirm with IT).
- Payment evidence is stored on the private disk (storage/app/private); never expose it publicly.
- Use MySQL/PostgreSQL by editing DB_* in .env.

# QFlow Automation Tests — Modules 2–8

These browser tests use Python + Selenium (Chrome).

## Setup

1. Install project dependencies and configure the Laravel `.env`.
2. Start QFlow: `php artisan serve`.
3. In a second terminal, run:

   ```powershell
   pip install -r automation_tests/requirements.txt
   $env:QFLOW_BASE_URL = "http://127.0.0.1:8000"
   python -m unittest discover -s automation_tests -p "test_*.py" -v
   ```

4. To see the browser, set `$env:QFLOW_HEADLESS = "0"`.

## Coverage

| Module | Automated coverage |
|---|---|
| 2 | Ticket form requirements, valid creation, invalid purpose rejection |
| 3 | Student dashboard and role access restriction |
| 4 | Chat widget opens, sends a question, and displays a response |
| 5 | Cashier dashboard and payment form fields when an active ticket exists |
| 6 | Public display sections and now-serving JSON endpoint |
| 7 | Admin dashboard, users, stations, reports, and FAQ pages |
| 8 | Cross-module student ticket creation and status-page smoke test |

Module 8 is an end-to-end smoke test, not a substitute for the complete staff-driven
Records → Accounting → Cashier → Release workflow. That workflow depends on the
queue state and should be run against a dedicated test database with seeded users.

## Test accounts

The default email/password pairs are read from `DatabaseSeeder.php`:
- Student: `student@qflow.test` / `student123`
- Records: `records@qflow.test` / `records123`
- Accounting: `accounting@qflow.test` / `accounting123`
- Cashier: `cashier@qflow.test` / `cashier123`
- Admin: `admin@qflow.test` / `admin123`

**Important:** These are development credentials only. Never use them in production.
The suite does not reset the database. If you need to seed demo users, use a dedicated
test database before running `php artisan migrate:fresh --seed`.

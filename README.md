# QFlow

**Records & Transactions Queue Management System with Integrated Inquiry Chatbot**

A web-based multi-station queue coordination, tracking, and self-service inquiry system for school Records, Accounting, and Cashier services.

Built with **Laravel 11 + Breeze (Tailwind CSS) + MySQL(phpMyAdmin)**.

---

## Prerequisites

Before setting up the project, make sure you have the following installed on your machine:

| Tool | Version | Download |
|---|---|---|
| **PHP** | 8.2 or higher | https://www.php.net/downloads |
| **Composer** | 2.x | https://getcomposer.org |
| **Node.js & NPM** | Node 20+, NPM 10+ | https://nodejs.org |
| **MySQL / MariaDB** | 8.0+ | (Included in XAMPP) |
| **XAMPP** (or Laragon) | Latest | https://www.apachefriends.org |
| **Git** | Latest | https://git-scm.com |
| **VS Code** | Latest | https://code.visualstudio.com |

**Recommended VS Code Extensions:**
- PHP Intelephense
- Laravel Blade Snippets
- Tailwind CSS IntelliSense
- Laravel Extra Intellisense

---

## 🚨 READ THIS FIRST — GitHub Rules for Beginners

Our team is new to Git and GitHub. **Read this entire section before doing anything.** It will save you from breaking the repo.

### The Three Golden Rules

1. **Never commit directly to `main` or `develop`.** Always work on your own branch(See Google Docs\Part 1 Tasks).
2. **Pull `develop` before you start working**. This gets everyone else's changes.
3. **One branch per task.** Delete your branch after it's merged.

### What Is a Branch?

A branch is a **safe copy of the project** where you can work without affecting anyone else.

- `main` — Final, demo-ready code only. **Protected — do not touch.**
- `develop` — Where everyone's work gets combined. **Protected — do not push directly.**
- `feature/your-name` — Your personal workspace. **This is where you work.**

Think of it like Google Docs: `develop` is the shared document, and your feature branch is a "suggesting mode" version where only you can edit until you're ready to propose changes.

### What Is a Pull Request (PR)?

When you finish your branch, you don't just push it — you **ask permission** to add your work into `develop`. That's called a **Pull Request**.

- You open the PR on GitHub
- Member 1 (or anyone assigned) reviews your code
- If it looks good → it gets merged into `develop`
- If something's wrong → reviewer leaves comments, you fix, and re-submit

**No code reaches `develop` without a PR.** This is how we keep the project from breaking.

---

## First-Time Setup (For New Collaborators)

Follow these steps **exactly** in order. Don't skip any.

### 1. Clone the Repository

Open your terminal (VS Code → Terminal → New Terminal) and run:

```bash
git clone -b develop <YOUR_GITHUB_REPO_URL>
cd qflow


## Additional Validation and Completion UX

- Ticket purpose is validated against the central `TicketPurpose::ALL` list on the server.
- Optional ticket notes are limited to 500 characters, trimmed, and displayed with a live character counter.
- Online payment requires a reference number; reference values are limited to 100 alphanumeric/hyphen characters.
- Invalid form submissions return field-level Laravel validation errors.
- When an owner's ticket reaches `completed`, the ticket status page displays a completion dialog with a **Go to Dashboard** action. The owner's status page refreshes periodically while the ticket is active so the dialog can appear after staff completes it.

## Python Browser Automation (Modules 2–8)

See `automation_tests/README.md`. The suite uses Selenium with Chrome and includes ticket validation, role dashboard access, chatbot interaction, payment UI checks, public display checks, admin page smoke tests, and an end-to-end student ticket/status flow.

Start Laravel with `php artisan serve`, then install and run:

```powershell
pip install -r automation_tests/requirements.txt
python -m unittest discover -s automation_tests -p "test_*.py" -v
```

The automation suite uses the development test users in `DatabaseSeeder.php`. Use a dedicated test database; the suite does not clear or reset your database.

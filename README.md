# Library Management System

A web-based library management system built with PHP, MySQL, and a Bootstrap-based
frontend. Supports three roles — Admin, Librarian, and Member — with book inventory
tracking, issue/return workflows, fines, reservations, and reporting.

## Features

- Role-based access: Admin, Librarian, Member
- Book catalog with categories, cover images, and per-copy inventory (accession numbers)
- Issue / return workflow with automatic due dates and overdue fine calculation
- Book renewal (member self-service or staff-assisted), blocked automatically
  once a loan is overdue, has hit its renewal limit, or another member is
  waiting on a reservation
- Due-soon reminders — a notification (and a "Due Soon" badge on the
  dashboard/My Books) goes out once per loan, 1-2 days before it's due;
  fires opportunistically on login, or via `cron/send-due-reminders.php`
  on a schedule
- Book reservation queue for titles that are fully checked out
- Fines management (overdue, lost, damaged) with pay/waive actions
- Member self-registration with admin approval
- In-app notifications
- Dashboard analytics (Chart.js) — monthly issues, category distribution, top borrowed books
- Reports with CSV export and a print-friendly view
- Activity/audit log of key actions
- Dark mode toggle (remembered per browser)
- Advanced catalog search — filter by category, availability, and publication
  year range, plus a "Popular This Month" and "More in this category" section
- Bulk book import via CSV (`admin/books/import.php`), with a downloadable
  sample template
- Member reviews & star ratings — only members who have actually borrowed a
  title can review it; admins can moderate (remove) reviews
- Barcode support — every copy gets a scannable Code128 barcode (via
  JsBarcode), printable copy labels, and a scan-to-issue / scan-to-return box
  on the Issue/Return screens for real barcode-scanner workflows
- Simulated online fine payment — a demo checkout + printable receipt for
  members, clearly labeled as a non-real transaction

## Requirements

- PHP 8.0+
- MySQL 5.7+ / MariaDB
- Apache (tested with Laragon on Windows)

## Setup

1. Copy this folder into your Laragon `www` directory:
   `D:\laragon\www\Library-Management-System`
2. Start Laragon (Apache + MySQL).
3. Create the database by importing `database/library_management_system.sql`
   using HeidiSQL, phpMyAdmin, or the CLI:
   ```
   mysql -u root -p < database/library_management_system.sql
   ```
4. Check `config/database.php` if your MySQL credentials differ from the
   Laragon defaults (`root` / no password).
5. (Optional) Load a full demo dataset — 24 books with generated cover art,
   14 members, borrowing history, fines, and reservations — by running:
   ```
   php database/seed_demo_data.php
   ```
   This replaces the minimal seed data above with a richer dataset for demos
   and screenshots. Safe to re-run at any time (it clears and rebuilds the
   catalog, member list, and transaction history each time).
6. Visit `http://localhost/Library-Management-System/` in your browser.

## Default Accounts

| Role      | Email                     | Password       |
|-----------|---------------------------|----------------|
| Admin     | admin@library.com         | Admin@123      |
| Librarian | librarian@library.com     | Librarian@123  |
| Member    | member@library.com        | Member@123     |

Change these passwords after the first login (Profile page).

## Project Structure

```
config/         Database and site configuration
includes/       Shared functions, auth guards, layout partials
assets/         CSS, JS, images
auth/           Login, registration, password reset
admin/          Admin-facing modules (books, members, librarians, fines, reports, settings, ...)
librarian/      Librarian dashboard and profile (shares admin modules for day-to-day tasks)
member/         Member self-service portal
api/            JSON endpoints used by the dashboard charts, notifications, and catalog search
database/       SQL schema + seed data
uploads/covers/ Uploaded book cover images
```

## Notes

- Fine rate, loan period, and max books per member are configurable under
  Admin → Settings.
- New member registrations are held as "pending" until approved from
  Admin → Members.
